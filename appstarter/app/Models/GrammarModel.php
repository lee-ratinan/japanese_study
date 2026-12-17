<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

/** Shared grammar points with example sentences. */
class GrammarModel
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function find(int $id): ?array
    {
        return $this->db->table('grammar')->where('id', $id)->get()->getRowArray();
    }

    public function examples(int $grammarId): array
    {
        return $this->db->table('grammar_example')->where('grammar_id', $grammarId)
            ->orderBy('sort_order')->get()->getResultArray();
    }

    /** @param list<array{sentence: string, reading: ?string, translation_en: ?string}> $examples */
    public function save(?int $id, array $data, array $examples, ?int $userId): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();
        if ($id) {
            $this->db->table('grammar')->where('id', $id)->update($data + ['updated_at' => $now]);
        } else {
            $this->db->table('grammar')->insert($data + ['created_by' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            $id = (int) $this->db->insertID();
        }
        $this->db->table('grammar_example')->where('grammar_id', $id)->delete();
        $order = 0;
        foreach ($examples as $ex) {
            if (trim($ex['sentence'] ?? '') === '') {
                continue;
            }
            $this->db->table('grammar_example')->insert([
                'grammar_id'     => $id,
                'sentence'       => trim($ex['sentence']),
                'reading'        => trim($ex['reading'] ?? '') ?: null,
                'translation_en' => trim($ex['translation_en'] ?? '') ?: null,
                'sort_order'     => ++$order,
            ]);
        }
        $this->db->transComplete();

        return $id;
    }

    /**
     * All grammar points (optionally filtered), with the user's progress.
     * $langs limits the list to those languages (null: every language).
     */
    public function listing(int $userId, ?string $lang, ?string $q, bool $mineOnly, ?array $langs = null): array
    {
        $b = $this->db->table('grammar g')
            ->select('g.*, ug.id AS in_list, ug.box, ug.due_at')
            ->join('user_grammar ug', 'ug.grammar_id = g.id AND ug.user_id = ' . (int) $userId, $mineOnly ? 'inner' : 'left');
        if ($lang) {
            $b->where('g.language_code', $lang);
        }
        if ($langs !== null) {
            $b->whereIn('g.language_code', $langs ?: ['']);
        }
        if ($q !== null && trim($q) !== '') {
            $q = trim($q);
            $b->groupStart()->like('g.pattern', $q)->orLike('g.meaning_en', $q)->orLike('g.explanation', $q)
              ->orWhereIn('g.id', static fn ($s) => $s->select('grammar_id')->from('grammar_example')
                  ->like('sentence', $q)->orLike('translation_en', $q))
              ->groupEnd();
        }

        return $b->orderBy('g.language_code')->orderBy('g.level')->orderBy('g.pattern')->get()->getResultArray();
    }
}
