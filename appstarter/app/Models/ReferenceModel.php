<?php

namespace App\Models;

/**
 * Read-only lookups for languages, parts of speech and form types.
 */
class ReferenceModel
{
    private $db;
    private static array $cache = [];

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** @return array<string, array> keyed by language code */
    public function languages(): array
    {
        return self::$cache['lang'] ??= array_column(
            $this->db->table('language')->orderBy('sort_order')->get()->getResultArray(),
            null,
            'code'
        );
    }

    /** All parts of speech, parents first, each with parent_name filled in. */
    public function partsOfSpeech(): array
    {
        if (isset(self::$cache['pos'])) {
            return self::$cache['pos'];
        }
        $rows = $this->db->table('part_of_speech p')
            ->select('p.*, parent.name_en AS parent_name, parent.code AS parent_code')
            ->join('part_of_speech parent', 'parent.id = p.parent_id', 'left')
            ->orderBy('COALESCE(parent.sort_order, p.sort_order)', '', false)
            ->orderBy('p.parent_id IS NOT NULL', '', false)
            ->orderBy('p.sort_order')
            ->get()->getResultArray();

        return self::$cache['pos'] = array_column($rows, null, 'id');
    }

    public function pos(?int $id): ?array
    {
        return $id ? ($this->partsOfSpeech()[$id] ?? null) : null;
    }

    /** @return array<string, array<int, array>> form types grouped by language code */
    public function formTypes(): array
    {
        if (isset(self::$cache['forms'])) {
            return self::$cache['forms'];
        }
        $out = [];
        foreach ($this->db->table('form_type')->orderBy('sort_order')->get()->getResultArray() as $row) {
            $out[$row['language_code']][] = $row;
        }

        return self::$cache['forms'] = $out;
    }
}
