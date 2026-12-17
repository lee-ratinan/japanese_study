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

    /**
     * The codes of the languages a user picked, in sort order, or [] when they never
     * picked any (which means every language).
     */
    public function chosenCodes(int $userId): array
    {
        if (! isset(self::$cache['mine'][$userId])) {
            $picked = array_column(
                $this->db->table('user_language')->select('language_code')->where('user_id', $userId)->get()->getResultArray(),
                'language_code'
            );
            // keep the global sort order
            self::$cache['mine'][$userId] = array_values(array_intersect(array_keys($this->languages()), $picked));
        }

        return self::$cache['mine'][$userId];
    }

    /** @return array<string, array> the languages the user studies (all of them when they never picked), keyed by code */
    public function myLanguages(int $userId): array
    {
        $codes = $this->chosenCodes($userId);

        return $codes ? array_intersect_key($this->languages(), array_flip($codes)) : $this->languages();
    }

    /** Replace the user's languages. Unknown codes are ignored. */
    public function setMyLanguages(int $userId, array $codes): void
    {
        $codes = array_values(array_intersect(array_keys($this->languages()), $codes));
        $this->db->transStart();
        $this->db->table('user_language')->where('user_id', $userId)->delete();
        if ($codes) {
            $this->db->table('user_language')->insertBatch(
                array_map(static fn ($c) => ['user_id' => $userId, 'language_code' => $c], $codes)
            );
        }
        $this->db->transComplete();
        unset(self::$cache['mine'][$userId]);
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
