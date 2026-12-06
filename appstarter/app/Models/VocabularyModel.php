<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

/**
 * The shared dictionary: words, their English meanings (many-to-many) and their other forms.
 * Words and meanings are shared by every user; what each user has learned lives in
 * study_user_vocabulary (see ReviewModel).
 */
class VocabularyModel
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function find(int $id): ?array
    {
        return $this->db->table('vocabulary')->where('id', $id)->get()->getRowArray();
    }

    public function findDuplicate(string $lang, string $word, ?string $reading, ?int $exceptId = null): ?array
    {
        $b = $this->db->table('vocabulary')->where(['language_code' => $lang, 'word' => $word]);
        $reading === null ? $b->where('reading', null) : $b->where('reading', $reading);
        if ($exceptId) {
            $b->where('id !=', $exceptId);
        }

        return $b->get()->getRowArray();
    }

    /**
     * Insert or update a word with its meanings and forms in one transaction.
     *
     * @param array $data     language_code, word, reading, romanization, pos_id, level, note
     * @param list<string> $meanings English meaning texts; existing ones (case-insensitive) are reused
     * @param array<int, array{form: string, reading: ?string}> $forms keyed by form_type_id
     */
    public function save(?int $id, array $data, array $meanings, array $forms, ?int $userId): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        if ($id) {
            $data['updated_at'] = $now;
            $this->db->table('vocabulary')->where('id', $id)->update($data);
        } else {
            $data += ['created_by' => $userId, 'created_at' => $now, 'updated_at' => $now];
            $this->db->table('vocabulary')->insert($data);
            $id = (int) $this->db->insertID();
        }

        $this->syncMeanings($id, $meanings, $userId);

        $this->db->table('vocabulary_form')->where('vocabulary_id', $id)->delete();
        foreach ($forms as $typeId => $f) {
            if (trim($f['form'] ?? '') === '') {
                continue;
            }
            $this->db->table('vocabulary_form')->insert([
                'vocabulary_id' => $id,
                'form_type_id'  => (int) $typeId,
                'form'          => trim($f['form']),
                'reading'       => trim($f['reading'] ?? '') ?: null,
            ]);
        }

        $this->db->transComplete();

        return $id;
    }

    /** Add meanings to a word without removing its current ones (used when a duplicate is entered). */
    public function addMeanings(int $id, array $meanings, ?int $userId): void
    {
        $current = array_column($this->meanings($id), 'meaning_en');
        $this->syncMeanings($id, array_merge($current, $meanings), $userId);
    }

    private function syncMeanings(int $vocabId, array $meanings, ?int $userId): void
    {
        $this->db->table('vocabulary_meaning')->where('vocabulary_id', $vocabId)->delete();
        $seen = [];
        foreach (array_values($meanings) as $order => $text) {
            $meaningId = $this->meaningId($text, $userId);
            if ($meaningId === null || isset($seen[$meaningId])) {
                continue;
            }
            $seen[$meaningId] = true;
            $this->db->table('vocabulary_meaning')->insert([
                'vocabulary_id' => $vocabId, 'meaning_id' => $meaningId, 'sort_order' => $order,
            ]);
        }
        // meanings no word uses any more are left in place: they are cheap and may be reused
    }

    /** Find a meaning by text (the column collation is case-insensitive) or create it. */
    public function meaningId(string $text, ?int $userId): ?int
    {
        $text = preg_replace('/\s+/u', ' ', trim($text));
        if ($text === '') {
            return null;
        }
        $row = $this->db->table('meaning')->select('id')->where('meaning_en', $text)->get()->getRowArray();
        if ($row) {
            return (int) $row['id'];
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('meaning')->insert([
            'meaning_en' => $text, 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function meanings(int $vocabId): array
    {
        return $this->db->table('vocabulary_meaning vm')
            ->select('m.id, m.meaning_en')
            ->join('meaning m', 'm.id = vm.meaning_id')
            ->where('vm.vocabulary_id', $vocabId)
            ->orderBy('vm.sort_order')
            ->get()->getResultArray();
    }

    /** @return array<int, array> forms keyed by form_type_id, with the form type name */
    public function forms(int $vocabId): array
    {
        $rows = $this->db->table('vocabulary_form f')
            ->select('f.*, t.code AS type_code, t.name_en AS type_name')
            ->join('form_type t', 't.id = f.form_type_id')
            ->where('f.vocabulary_id', $vocabId)
            ->orderBy('t.sort_order')
            ->get()->getResultArray();

        return array_column($rows, null, 'form_type_id');
    }

    /**
     * Words in any language that share a meaning with this word, grouped by meaning id.
     * This is what links 食べる to 吃 and 食 through the shared meaning "to eat".
     */
    public function relatedByMeaning(int $vocabId): array
    {
        $rows = $this->db->table('vocabulary_meaning mine')
            ->select('mine.meaning_id, v.id, v.language_code, v.word, v.reading, v.romanization')
            ->join('vocabulary_meaning other', 'other.meaning_id = mine.meaning_id AND other.vocabulary_id != mine.vocabulary_id')
            ->join('vocabulary v', 'v.id = other.vocabulary_id')
            ->where('mine.vocabulary_id', $vocabId)
            ->orderBy('v.language_code')->orderBy('v.word')
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['meaning_id']][] = $r;
        }

        return $out;
    }

    /** Meaning texts for many words at once: [vocab_id => 'a; b; c'] */
    public function meaningSummaries(array $vocabIds): array
    {
        if (! $vocabIds) {
            return [];
        }
        $rows = $this->db->table('vocabulary_meaning vm')
            ->select('vm.vocabulary_id, m.meaning_en')
            ->join('meaning m', 'm.id = vm.meaning_id')
            ->whereIn('vm.vocabulary_id', $vocabIds)
            ->orderBy('vm.vocabulary_id')->orderBy('vm.sort_order')
            ->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['vocabulary_id']][] = $r['meaning_en'];
        }

        return array_map(fn ($list) => implode('; ', $list), $out);
    }

    /**
     * Search the whole dictionary by word, reading, romanization, English meaning,
     * or any stored form (so 食べて finds 食べる). Exact matches come first.
     *
     * @return list<array> rows; matched_form / matched_form_type are set when found through a form
     */
    public function search(string $q, ?string $lang, int $userId, int $limit = 50): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        // also try the hiragana version so カタカナ input finds ひらがな readings
        $terms = array_values(array_unique([$q, mb_convert_kana($q, 'c', 'UTF-8')]));

        $b = $this->db->table('vocabulary v')
            ->select('v.*, uv.id AS in_list, uv.box, uv.due_at')
            ->join('user_vocabulary uv', 'uv.vocabulary_id = v.id AND uv.user_id = ' . (int) $userId, 'left')
            ->groupStart();
        foreach ($terms as $t) {
            $b->orLike('v.word', $t)->orLike('v.reading', $t)->orLike('v.romanization', $t);
        }
        $b->orWhereIn('v.id', static fn ($sub) => $sub->select('vocabulary_id')->from('vocabulary_form')
            ->groupStart()->whereIn('form', $terms)->orWhereIn('reading', $terms)->groupEnd());
        $b->orWhereIn('v.id', static fn ($sub) => $sub->select('vm.vocabulary_id')->from('vocabulary_meaning vm')
            ->join('meaning m', 'm.id = vm.meaning_id')->like('m.meaning_en', $q));
        $b->groupEnd();
        if ($lang) {
            $b->where('v.language_code', $lang);
        }
        $exact = implode(',', array_map(fn ($t) => $this->db->escape($t), $terms));
        $rows = $b->orderBy("(v.word IN ({$exact}) OR v.reading IN ({$exact}))", 'DESC', false)
            ->orderBy('CHAR_LENGTH(v.word)', 'ASC', false)
            ->limit($limit)->get()->getResultArray();

        if (! $rows) {
            return [];
        }
        // which rows were found through a conjugated form?
        $forms = $this->db->table('vocabulary_form f')
            ->select('f.vocabulary_id, f.form, t.name_en')
            ->join('form_type t', 't.id = f.form_type_id')
            ->whereIn('f.vocabulary_id', array_column($rows, 'id'))
            ->groupStart()->whereIn('f.form', $terms)->orWhereIn('f.reading', $terms)->groupEnd()
            ->get()->getResultArray();
        $byVocab = array_column($forms, null, 'vocabulary_id');
        foreach ($rows as &$r) {
            $r['matched_form'] = $byVocab[$r['id']]['form'] ?? null;
            $r['matched_form_type'] = $byVocab[$r['id']]['name_en'] ?? null;
        }

        return $rows;
    }

    /** Meaning suggestions for the add-word form. */
    public function suggestMeanings(string $q, int $limit = 10): array
    {
        if (trim($q) === '') {
            return [];
        }

        return array_column(
            $this->db->table('meaning')->select('meaning_en')->like('meaning_en', trim($q), 'after')
                ->orLike('meaning_en', ' ' . trim($q))->orderBy('CHAR_LENGTH(meaning_en)', 'ASC', false)
                ->limit($limit)->get()->getResultArray(),
            'meaning_en'
        );
    }
}
