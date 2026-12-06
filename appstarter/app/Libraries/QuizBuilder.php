<?php

namespace App\Libraries;

use App\Models\ReferenceModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Builds quiz questions from the items a user has learned, most overdue first.
 *
 * Every question is a plain array so the whole quiz can sit in the session:
 *   item_type, item_id, prompt, prompt_sub, ask, kind ('choice'|'typed'),
 *   options (choice), correct (choice index), accept (typed answers), answer (shown after)
 */
class QuizBuilder
{
    public const MODES = [
        'meaning' => ['Word → meaning', 'See a word, pick its English meaning.', 'choice'],
        'word'    => ['Meaning → word', 'See the English meaning, pick the word.', 'choice'],
        'reading' => ['Reading', 'See the word, type its reading (kana, zhuyin, jyutping or romanization).', 'typed'],
        'form'    => ['Conjugation', 'See the dictionary form, type the requested form (te-form, nai-form…).', 'typed'],
        'cross'   => ['Across languages', 'See a word, pick the word with the same meaning in another language.', 'choice'],
        'grammar' => ['Grammar', 'See a grammar pattern, pick what it means.', 'choice'],
    ];

    private BaseConnection $db;
    private array $languages;

    public function __construct()
    {
        $this->db = db_connect();
        $this->languages = (new ReferenceModel())->languages();
    }

    /**
     * @param array{mode: string, lang: string, lang2?: string, count: int, due_only: bool, pos?: int} $o
     * @return list<array>
     */
    public function build(int $userId, array $o): array
    {
        $count = max(1, min(50, (int) $o['count']));

        return match ($o['mode']) {
            'meaning' => $this->meaningQuestions($userId, $o, $count),
            'word'    => $this->wordQuestions($userId, $o, $count),
            'reading' => $this->readingQuestions($userId, $o, $count),
            'form'    => $this->formQuestions($userId, $o, $count),
            'cross'   => $this->crossQuestions($userId, $o, $count),
            'grammar' => $this->grammarQuestions($userId, $o, $count),
            default   => [],
        };
    }

    // ------------------------------------------------------------------ item selection

    /** The user's words in a language, due ones first (then random). */
    private function pickWords(int $userId, array $o, int $count, ?callable $extra = null): array
    {
        $b = $this->db->table('user_vocabulary uv')
            ->select('v.*, uv.box')
            ->join('vocabulary v', 'v.id = uv.vocabulary_id')
            ->where('uv.user_id', $userId)
            ->where('v.language_code', $o['lang']);
        if (! empty($o['pos'])) {
            $pos = (int) $o['pos'];
            $b->groupStart()->where('v.pos_id', $pos)
              ->orWhereIn('v.pos_id', static fn ($s) => $s->select('id')->from('part_of_speech')->where('parent_id', $pos))
              ->groupEnd();
        }
        if (! empty($o['due_only'])) {
            $b->where('uv.due_at <=', date('Y-m-d H:i:s'));
        }
        if ($extra) {
            $extra($b);
        }

        return $b->orderBy('(uv.due_at <= NOW()) DESC, uv.due_at ASC, RAND()', '', false)
            ->limit($count)->get()->getResultArray();
    }

    private function meaningIds(int $vocabId): array
    {
        return array_map('intval', array_column(
            $this->db->table('vocabulary_meaning')->select('meaning_id')->where('vocabulary_id', $vocabId)->get()->getResultArray(),
            'meaning_id'
        ));
    }

    private function meaningText(int $vocabId, int $max = 3): string
    {
        $rows = $this->db->table('vocabulary_meaning vm')->select('m.meaning_en')
            ->join('meaning m', 'm.id = vm.meaning_id')
            ->where('vm.vocabulary_id', $vocabId)->orderBy('vm.sort_order')->limit($max)
            ->get()->getResultArray();

        return implode('; ', array_column($rows, 'meaning_en'));
    }

    /**
     * Random words in $lang that share no meaning with the target, so a distractor
     * can never also be a right answer. Prefers the same part of speech.
     */
    private function distractorWords(string $lang, array $excludeMeaningIds, array $excludeVocabIds, ?int $posId, int $n): array
    {
        $b = $this->db->table('vocabulary v')->select('v.*')
            ->where('v.language_code', $lang)
            ->whereNotIn('v.id', $excludeVocabIds ?: [0]);
        if ($excludeMeaningIds) {
            $b->whereNotIn('v.id', static fn ($s) => $s->select('vocabulary_id')->from('vocabulary_meaning')->whereIn('meaning_id', $excludeMeaningIds));
        }
        $order = $posId ? '(v.pos_id = ' . (int) $posId . ') DESC, RAND()' : 'RAND()';

        return $b->orderBy($order, '', false)->limit($n)->get()->getResultArray();
    }

    private function wordLabel(array $v): string
    {
        $label = $v['word'];
        if (! empty($v['reading']) && $v['reading'] !== $v['word']) {
            $label .= '（' . $v['reading'] . '）';
        }

        return $label;
    }

    /** Shuffle options and remember where the correct one landed. */
    private function choice(array $base, string $correct, array $wrong): ?array
    {
        $wrong = array_values(array_unique(array_filter($wrong, fn ($w) => $w !== '' && $w !== $correct)));
        if (count($wrong) < 1) {
            return null; // not enough other items to make a choice question
        }
        $options = array_merge([$correct], array_slice($wrong, 0, 3));
        shuffle($options);

        return $base + [
            'kind'    => 'choice',
            'options' => $options,
            'correct' => array_search($correct, $options, true),
            'answer'  => $correct,
        ];
    }

    // ------------------------------------------------------------------ modes

    private function meaningQuestions(int $userId, array $o, int $count): array
    {
        $out = [];
        foreach ($this->pickWords($userId, $o, $count) as $v) {
            $mIds = $this->meaningIds((int) $v['id']);
            if (! $mIds) {
                continue;
            }
            $wrong = array_map(
                fn ($d) => $this->meaningText((int) $d['id']),
                $this->distractorWords($v['language_code'], $mIds, [(int) $v['id']], $v['pos_id'] ? (int) $v['pos_id'] : null, 3)
            );
            $q = $this->choice([
                'item_type' => 'vocabulary', 'item_id' => (int) $v['id'],
                'prompt' => $v['word'], 'prompt_sub' => $this->readingOf($v), 'ask' => 'What does this mean?',
            ], $this->meaningText((int) $v['id']), $wrong);
            if ($q) {
                $out[] = $q;
            }
        }

        return $out;
    }

    private function wordQuestions(int $userId, array $o, int $count): array
    {
        $out = [];
        foreach ($this->pickWords($userId, $o, $count) as $v) {
            $mIds = $this->meaningIds((int) $v['id']);
            if (! $mIds) {
                continue;
            }
            $wrong = array_map(
                fn ($d) => $this->wordLabel($d),
                $this->distractorWords($v['language_code'], $mIds, [(int) $v['id']], $v['pos_id'] ? (int) $v['pos_id'] : null, 3)
            );
            $q = $this->choice([
                'item_type' => 'vocabulary', 'item_id' => (int) $v['id'],
                'prompt' => $this->meaningText((int) $v['id']), 'prompt_sub' => null,
                'ask' => 'Which ' . $this->languages[$v['language_code']]['name_en'] . ' word is this?',
            ], $this->wordLabel($v), $wrong);
            if ($q) {
                $out[] = $q;
            }
        }

        return $out;
    }

    private function readingQuestions(int $userId, array $o, int $count): array
    {
        $words = $this->pickWords($userId, $o, $count, static function ($b) {
            $b->groupStart()
              ->groupStart()->where('v.reading IS NOT NULL')->where('v.reading != v.word')->groupEnd()
              ->orWhere("v.romanization IS NOT NULL AND v.romanization != ''")
              ->groupEnd();
        });
        $out = [];
        foreach ($words as $v) {
            $accept = array_values(array_filter([$v['reading'] !== $v['word'] ? $v['reading'] : null, $v['romanization']]));
            $lang = $this->languages[$v['language_code']];
            $labels = array_filter([$lang['reading_label'], $lang['romanization_label']]);
            $out[] = [
                'item_type' => 'vocabulary', 'item_id' => (int) $v['id'],
                'prompt' => $v['word'], 'prompt_sub' => $this->meaningText((int) $v['id']),
                'ask' => 'Type the reading (' . implode(' or ', $labels) . ')',
                'kind' => 'typed', 'accept' => $accept, 'answer' => implode(' / ', $accept),
            ];
        }

        return $out;
    }

    private function formQuestions(int $userId, array $o, int $count): array
    {
        $words = $this->pickWords($userId, $o, $count, static function ($b) {
            $b->whereIn('v.id', static fn ($s) => $s->select('vocabulary_id')->from('vocabulary_form'));
        });
        $out = [];
        foreach ($words as $v) {
            $form = $this->db->table('vocabulary_form f')
                ->select('f.form, f.reading, t.name_en')
                ->join('form_type t', 't.id = f.form_type_id')
                ->where('f.vocabulary_id', $v['id'])->orderBy('RAND()', '', false)->limit(1)
                ->get()->getRowArray();
            if (! $form) {
                continue;
            }
            $accept = array_values(array_filter([$form['form'], $form['reading']]));
            $out[] = [
                'item_type' => 'vocabulary', 'item_id' => (int) $v['id'],
                'prompt' => $this->wordLabel($v), 'prompt_sub' => $this->meaningText((int) $v['id']),
                'ask' => 'Type the ' . $form['name_en'],
                'kind' => 'typed', 'accept' => $accept,
                'answer' => $form['form'] . ($form['reading'] && $form['reading'] !== $form['form'] ? '（' . $form['reading'] . '）' : ''),
            ];
        }

        return $out;
    }

    private function crossQuestions(int $userId, array $o, int $count): array
    {
        $lang2 = $o['lang2'] ?? '';
        if (! isset($this->languages[$lang2]) || $lang2 === $o['lang']) {
            return [];
        }
        // only words that share a meaning with at least one word in the other language
        $words = $this->pickWords($userId, $o, $count, static function ($b) use ($lang2) {
            $b->whereIn('v.id', static fn ($s) => $s->select('a.vocabulary_id')->from('vocabulary_meaning a')
                ->join('vocabulary_meaning b', 'b.meaning_id = a.meaning_id')
                ->join('vocabulary w', 'w.id = b.vocabulary_id')
                ->where('w.language_code', $lang2));
        });
        $out = [];
        foreach ($words as $v) {
            $mIds = $this->meaningIds((int) $v['id']);
            $match = $this->db->table('vocabulary w')->select('w.*')
                ->join('vocabulary_meaning vm', 'vm.vocabulary_id = w.id')
                ->where('w.language_code', $lang2)->whereIn('vm.meaning_id', $mIds)
                ->orderBy('RAND()', '', false)->limit(1)->get()->getRowArray();
            if (! $match) {
                continue;
            }
            $wrong = array_map(fn ($d) => $this->wordLabel($d), $this->distractorWords($lang2, $mIds, [(int) $match['id']], null, 3));
            $q = $this->choice([
                'item_type' => 'vocabulary', 'item_id' => (int) $v['id'],
                'prompt' => $v['word'], 'prompt_sub' => $this->readingOf($v),
                'ask' => 'Same meaning in ' . $this->languages[$lang2]['name_en'] . '?',
            ], $this->wordLabel($match), $wrong);
            if ($q) {
                $q['answer'] .= ' — ' . $this->meaningText((int) $v['id']);
                $out[] = $q;
            }
        }

        return $out;
    }

    private function grammarQuestions(int $userId, array $o, int $count): array
    {
        $b = $this->db->table('user_grammar ug')->select('g.*')
            ->join('grammar g', 'g.id = ug.grammar_id')
            ->where('ug.user_id', $userId)->where('g.language_code', $o['lang']);
        if (! empty($o['due_only'])) {
            $b->where('ug.due_at <=', date('Y-m-d H:i:s'));
        }
        $items = $b->orderBy('(ug.due_at <= NOW()) DESC, ug.due_at ASC, RAND()', '', false)->limit($count)->get()->getResultArray();
        $out = [];
        foreach ($items as $g) {
            $wrong = array_column($this->db->table('grammar')->select('meaning_en')
                ->where('language_code', $g['language_code'])->where('id !=', $g['id'])
                ->where('meaning_en !=', $g['meaning_en'])
                ->orderBy('RAND()', '', false)->limit(3)->get()->getResultArray(), 'meaning_en');
            $q = $this->choice([
                'item_type' => 'grammar', 'item_id' => (int) $g['id'],
                'prompt' => $g['pattern'], 'prompt_sub' => $g['connection'], 'ask' => 'What does this pattern mean?',
            ], $g['meaning_en'], $wrong);
            if ($q) {
                $out[] = $q;
            }
        }

        return $out;
    }

    /** The reading as a hint under the word, when it differs from the word itself. */
    private function readingOf(array $v): ?string
    {
        $parts = array_filter([
            ! empty($v['reading']) && $v['reading'] !== $v['word'] ? $v['reading'] : null,
            $v['romanization'] ?: null,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }

    // ------------------------------------------------------------------ grading

    public function isCorrect(array $question, string $given): bool
    {
        if ($question['kind'] === 'choice') {
            return $given !== '' && (int) $given === (int) $question['correct'];
        }
        $g = self::normalize($given);
        if ($g === '') {
            return false;
        }
        foreach ($question['accept'] as $a) {
            if ($g === self::normalize($a)) {
                return true;
            }
            // romanization: ignore tone marks / tone numbers, so "xuexi" matches "xuéxí"
            if (self::looseLatin($g) !== '' && self::looseLatin($g) === self::looseLatin($a)) {
                return true;
            }
        }

        return false;
    }

    /** Trim, drop spaces, katakana → hiragana, full-width ASCII → half-width, lower-case. */
    public static function normalize(string $s): string
    {
        $s = mb_convert_kana(trim($s), 'acs', 'UTF-8');
        $s = preg_replace('/[\s・]+/u', '', $s);

        return mb_strtolower($s, 'UTF-8');
    }

    /** For Latin-script answers only: strip accents and tone digits. Returns '' for non-Latin text. */
    private static function looseLatin(string $s): string
    {
        $s = self::normalize($s);
        if (! preg_match('/^[\p{Latin}\p{Mn}0-9\'’-]+$/u', $s)) {
            return '';
        }
        $s = \Normalizer::normalize($s, \Normalizer::FORM_D);

        return preg_replace('/[\p{Mn}0-9\'’-]/u', '', $s);
    }
}
