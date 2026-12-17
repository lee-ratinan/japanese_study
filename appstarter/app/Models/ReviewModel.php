<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

/**
 * Per-user learning state: which words / grammar points a user has learned, and
 * when each is next due for review (a simple Leitner-box spaced repetition).
 *
 * Box 0 = new or just missed (due now). Each correct answer moves it up a box and
 * pushes the next review further out; a wrong answer drops it back to box 0.
 */
class ReviewModel
{
    /** box => days until next review after a correct answer lands it in that box */
    public const INTERVAL_DAYS = [0 => 0, 1 => 1, 2 => 3, 3 => 7, 4 => 14, 5 => 30];
    public const MAX_BOX = 5;
    public const TYPES = ['vocabulary', 'grammar'];

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * The codes of the languages the user picked ([] = every language). Hidden languages
     * stay in the database (and in quizzes and search); they are only left out of lists
     * and stats. Call this before building a query: it runs a query of its own, which
     * would reset the table aliases of a query still being built.
     */
    private function chosen(int $userId): array
    {
        return (new ReferenceModel())->chosenCodes($userId);
    }

    /** Limits a query to the given language codes ([] = no limit). */
    private static function onlyMine($b, array $codes, string $column = 'v.language_code')
    {
        if ($codes) {
            $b->whereIn($column, $codes);
        }

        return $b;
    }

    private function table(string $type): string
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown item type {$type}");
        }

        return 'user_' . $type;
    }

    public function get(int $userId, string $type, int $itemId): ?array
    {
        return $this->db->table($this->table($type))
            ->where(['user_id' => $userId, $type . '_id' => $itemId])->get()->getRowArray();
    }

    /** Mark an item as learned by the user. Does nothing if it is already in their list. */
    public function add(int $userId, string $type, int $itemId): void
    {
        if ($this->get($userId, $type, $itemId)) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table($this->table($type))->insert([
            'user_id' => $userId, $type . '_id' => $itemId, 'box' => 0, 'due_at' => $now, 'created_at' => $now,
        ]);
    }

    public function remove(int $userId, string $type, int $itemId): void
    {
        $this->db->table($this->table($type))->where(['user_id' => $userId, $type . '_id' => $itemId])->delete();
    }

    /** Record a quiz answer: move the item between boxes and log it. */
    public function record(int $userId, string $type, int $itemId, bool $correct, string $mode): void
    {
        $row = $this->get($userId, $type, $itemId);
        $now = time();
        if ($row) {
            $box = $correct ? min((int) $row['box'] + 1, self::MAX_BOX) : 0;
            $this->db->table($this->table($type))->where('id', $row['id'])->update([
                'box'              => $box,
                'due_at'           => date('Y-m-d H:i:s', $now + self::INTERVAL_DAYS[$box] * 86400),
                'correct_count'    => (int) $row['correct_count'] + ($correct ? 1 : 0),
                'wrong_count'      => (int) $row['wrong_count'] + ($correct ? 0 : 1),
                'last_reviewed_at' => date('Y-m-d H:i:s', $now),
            ]);
        }
        $this->db->table('quiz_log')->insert([
            'user_id' => $userId, 'mode' => $mode, 'item_type' => $type, 'item_id' => $itemId,
            'is_correct' => $correct ? 1 : 0, 'answered_at' => date('Y-m-d H:i:s', $now),
        ]);
    }

    /**
     * The user's words, with filters and paging. With show=new it lists dictionary
     * words the user has not learned yet instead, so they can pick new ones to learn.
     */
    public function myWords(int $userId, array $filters, int $limit, int $offset): array
    {
        if (($filters['show'] ?? '') === 'new') {
            return $this->newWords($userId, $filters, $limit, $offset);
        }
        $b = $this->myWordsBuilder($userId, $filters);
        $total = $b->countAllResults(false);
        $sort = match ($filters['sort'] ?? '') {
            'word'   => 'v.word ASC',
            'due'    => 'uv.due_at ASC',
            'weak'   => 'uv.box ASC, uv.wrong_count DESC',
            default  => 'uv.created_at DESC',
        };
        $rows = $b->select('v.*, uv.box, uv.due_at, uv.correct_count, uv.wrong_count, uv.created_at AS learned_at')
            ->orderBy($sort, '', false)->limit($limit, $offset)->get()->getResultArray();

        return [$rows, $total];
    }

    /** Dictionary words not in the user's list, with the same language / type / level filters. */
    private function newWords(int $userId, array $filters, int $limit, int $offset): array
    {
        $codes = $this->chosen($userId);
        $b = $this->db->table('vocabulary v')
            ->whereNotIn('v.id', static fn ($s) => $s->select('vocabulary_id')->from('user_vocabulary')->where('user_id', $userId));
        self::onlyMine($b, $codes);
        $this->applyWordFilters($b, $filters);
        $total = $b->countAllResults(false);
        $sort = ($filters['sort'] ?? '') === 'word' ? 'v.word ASC' : 'v.created_at DESC';
        $rows = $b->select('v.*, NULL AS box, NULL AS due_at, NULL AS correct_count, NULL AS wrong_count, NULL AS learned_at', false)
            ->orderBy($sort, '', false)->limit($limit, $offset)->get()->getResultArray();

        return [$rows, $total];
    }

    private function myWordsBuilder(int $userId, array $f)
    {
        $codes = $this->chosen($userId);
        $b = $this->db->table('user_vocabulary uv')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId);
        self::onlyMine($b, $codes);
        $this->applyWordFilters($b, $f);
        if (! empty($f['due'])) {
            $b->where('uv.due_at <=', date('Y-m-d H:i:s'));
        }

        return $b;
    }

    private function applyWordFilters($b, array $f): void
    {
        if (! empty($f['lang'])) {
            $b->where('v.language_code', $f['lang']);
        }
        if (! empty($f['pos'])) {
            // a parent (e.g. "verb") also matches its subtypes (Group 1/2/3)
            $b->groupStart()->where('v.pos_id', (int) $f['pos'])
              ->orWhereIn('v.pos_id', static fn ($s) => $s->select('id')->from('part_of_speech')->where('parent_id', (int) $f['pos']))
              ->groupEnd();
        }
        if (! empty($f['level'])) {
            $b->where('v.level', $f['level']);
        }
    }

    /** How many words the user has learned in each language, hidden ones included: [code => count]. */
    public function wordCounts(int $userId): array
    {
        return array_map('intval', array_column($this->db->table('user_vocabulary uv')
            ->select('v.language_code, COUNT(*) AS n')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId)->groupBy('v.language_code')
            ->get()->getResultArray(), 'n', 'language_code'));
    }

    /** Numbers for the dashboard. */
    public function stats(int $userId): array
    {
        $codes = $this->chosen($userId);
        $now = date('Y-m-d H:i:s');
        $byLang = self::onlyMine($this->db->table('user_vocabulary uv')
            ->select('v.language_code, COUNT(*) AS total, SUM(uv.due_at <= ' . $this->db->escape($now) . ') AS due, SUM(uv.box >= 4) AS strong')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId), $codes)->groupBy('v.language_code')
            ->get()->getResultArray();
        $grammar = self::onlyMine($this->db->table('user_grammar ug')
            ->select('COUNT(*) AS total, SUM(ug.due_at <= ' . $this->db->escape($now) . ') AS due')
            ->join('grammar g', 'g.id = ug.grammar_id')
            ->where('ug.user_id', $userId), $codes, 'g.language_code')->get()->getRowArray();
        $week = $this->db->table('quiz_log')
            ->select('COUNT(*) AS answered, SUM(is_correct) AS correct')
            ->where('user_id', $userId)->where('answered_at >=', date('Y-m-d H:i:s', strtotime('-7 days')))
            ->get()->getRowArray();
        $boxRows = self::onlyMine($this->db->table('user_vocabulary uv')
            ->select('v.language_code, uv.box, COUNT(*) AS n')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId), $codes)->groupBy(['v.language_code', 'uv.box'])
            ->get()->getResultArray();
        $boxesByLang = [];
        $boxes = [];
        foreach ($boxRows as $r) {
            $boxesByLang[$r['language_code']][(int) $r['box']] = (int) $r['n'];
            $boxes[$r['box']] = ($boxes[$r['box']] ?? 0) + (int) $r['n'];
        }
        ksort($boxes);

        return [
            'by_language'       => array_column($byLang, null, 'language_code'),
            'grammar'           => ['total' => (int) $grammar['total'], 'due' => (int) $grammar['due']],
            'week'              => ['answered' => (int) $week['answered'], 'correct' => (int) $week['correct']],
            'boxes'             => $boxes,
            'boxes_by_language' => $boxesByLang,
        ];
    }

    /** Answers per day for the last 7 days, oldest first: ['Y-m-d' => count]. */
    public function answersByDay(int $userId): array
    {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $days[date('Y-m-d', strtotime("-{$i} days"))] = 0;
        }
        $rows = $this->db->table('quiz_log')
            ->select('DATE(answered_at) AS d, COUNT(*) AS n')
            ->where('user_id', $userId)->where('answered_at >=', array_key_first($days) . ' 00:00:00')
            ->groupBy('DATE(answered_at)')->get()->getResultArray();
        foreach ($rows as $r) {
            if (isset($days[$r['d']])) {
                $days[$r['d']] = (int) $r['n'];
            }
        }

        return $days;
    }

    /** The user's words with the earliest review dates: the top of their review pile. */
    public function pile(int $userId, int $limit = 3): array
    {
        $codes = $this->chosen($userId);

        return self::onlyMine($this->db->table('user_vocabulary uv')
            ->select('v.id, v.language_code, v.word, v.reading, v.romanization, v.pos_id, uv.box, uv.due_at')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId), $codes)->orderBy('uv.due_at', 'ASC')->limit($limit)
            ->get()->getResultArray();
    }

    public function recentWords(int $userId, int $limit = 8): array
    {
        $codes = $this->chosen($userId);

        return self::onlyMine($this->db->table('user_vocabulary uv')
            ->select('v.id, v.language_code, v.word, v.reading, uv.created_at AS learned_at')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId), $codes)->orderBy('uv.created_at', 'DESC')->limit($limit)
            ->get()->getResultArray();
    }
}
