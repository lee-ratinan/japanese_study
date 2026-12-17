<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Languages, parts of speech and form types. Safe to re-run: existing codes are skipped.
 * To add a language later, add a row here (or insert into study_language) and re-run.
 */
class ReferenceSeeder extends Seeder
{
    public function run()
    {
        $languages = [
            ['code' => 'ja',    'name_en' => 'Japanese',           'native_name' => '日本語',   'reading_label' => 'Kana',     'romanization_label' => 'Romaji', 'sort_order' => 1],
            ['code' => 'zh-TW', 'name_en' => 'Taiwanese Mandarin', 'native_name' => '台灣華語', 'reading_label' => 'Zhuyin',   'romanization_label' => 'Pinyin', 'sort_order' => 2],
            ['code' => 'yue',   'name_en' => 'Cantonese',          'native_name' => '廣東話',   'reading_label' => 'Jyutping', 'romanization_label' => null,     'sort_order' => 3],
            ['code' => 'vi',    'name_en' => 'Vietnamese',         'native_name' => 'Tiếng Việt', 'reading_label' => null,     'romanization_label' => null,     'sort_order' => 9],
            ['code' => 'it',    'name_en' => 'Italian',            'native_name' => 'italiano', 'reading_label' => null,       'romanization_label' => null,     'sort_order' => 10],
            ['code' => 'de',    'name_en' => 'German',             'native_name' => 'Deutsch',  'reading_label' => null,       'romanization_label' => null,     'sort_order' => 11],
            ['code' => 'fr',    'name_en' => 'French',             'native_name' => 'français', 'reading_label' => null,       'romanization_label' => null,     'sort_order' => 12],
        ];
        foreach ($languages as $row) {
            if (! $this->db->table('language')->where('code', $row['code'])->countAllResults()) {
                $this->db->table('language')->insert($row);
            }
        }

        // [code, name, language, conjugation, children]
        $pos = [
            ['noun', 'Noun', null, null, []],
            ['pronoun', 'Pronoun', null, null, []],
            ['verb', 'Verb', null, null, [
                ['v1', 'Verb – Group 1 (godan, う-verb)', 'ja', 'godan'],
                ['v2', 'Verb – Group 2 (ichidan, る-verb)', 'ja', 'ichidan'],
                ['v3', 'Verb – Group 3 (irregular: する / 来る)', 'ja', 'irregular'],
            ]],
            ['adjective', 'Adjective', null, null, [
                ['i-adj', 'い-adjective', 'ja', 'i_adj'],
                ['na-adj', 'な-adjective', 'ja', 'na_adj'],
            ]],
            ['adverb', 'Adverb', null, null, []],
            ['particle', 'Particle', null, null, []],
            ['conjunction', 'Conjunction', null, null, []],
            ['counter', 'Counter / Measure word', null, null, []],
            ['interjection', 'Interjection', null, null, []],
            ['expression', 'Expression / Phrase', null, null, []],
            ['prefix', 'Prefix', null, null, []],
            ['suffix', 'Suffix', null, null, []],
            ['determiner', 'Demonstrative / Determiner', null, null, []],
            ['question', 'Question word', null, null, []],
        ];
        $order = 0;
        foreach ($pos as [$code, $name, $lang, $conj, $children]) {
            $parentId = $this->upsertPos($code, $name, $lang, $conj, null, ++$order);
            foreach ($children as $i => [$cCode, $cName, $cLang, $cConj]) {
                $this->upsertPos($cCode, $cName, $cLang, $cConj, $parentId, $i + 1);
            }
        }

        // Codes must match the keys returned by App\Libraries\JapaneseConjugator
        $forms = [
            ['masu', 'masu-form (polite)'],
            ['te', 'te-form'],
            ['ta', 'ta-form (past)'],
            ['nai', 'nai-form (negative)'],
            ['nakatta', 'nakatta-form (past negative)'],
            ['potential', 'Potential form'],
            ['volitional', 'Volitional form'],
            ['ba', 'ba-form (conditional)'],
            ['passive', 'Passive form'],
            ['causative', 'Causative form'],
            ['imperative', 'Imperative form'],
        ];
        foreach ($forms as $i => [$code, $name]) {
            $exists = $this->db->table('form_type')->where(['language_code' => 'ja', 'code' => $code])->countAllResults();
            if (! $exists) {
                $this->db->table('form_type')->insert(['language_code' => 'ja', 'code' => $code, 'name_en' => $name, 'sort_order' => $i + 1]);
            }
        }
    }

    private function upsertPos(string $code, string $name, ?string $lang, ?string $conj, ?int $parentId, int $order): int
    {
        $row = $this->db->table('part_of_speech')->where('code', $code)->get()->getRowArray();
        if ($row) {
            return (int) $row['id'];
        }
        $this->db->table('part_of_speech')->insert([
            'code' => $code, 'name_en' => $name, 'language_code' => $lang,
            'conjugation' => $conj, 'parent_id' => $parentId, 'sort_order' => $order,
        ]);

        return (int) $this->db->insertID();
    }
}
