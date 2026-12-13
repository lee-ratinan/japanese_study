<?php

namespace App\Controllers;

class Hangul extends BaseController
{
    /** Initial consonants in Unicode order, with Revised Romanization and the letter's name. */
    private const INITIALS = [
        ['ㄱ', 'g', '기역', 'giyeok'], ['ㄲ', 'kk', '쌍기역', 'ssang-giyeok'], ['ㄴ', 'n', '니은', 'nieun'],
        ['ㄷ', 'd', '디귿', 'digeut'], ['ㄸ', 'tt', '쌍디귿', 'ssang-digeut'], ['ㄹ', 'r', '리을', 'rieul'],
        ['ㅁ', 'm', '미음', 'mieum'], ['ㅂ', 'b', '비읍', 'bieup'], ['ㅃ', 'pp', '쌍비읍', 'ssang-bieup'],
        ['ㅅ', 's', '시옷', 'siot'], ['ㅆ', 'ss', '쌍시옷', 'ssang-siot'], ['ㅇ', '', '이응', 'ieung'],
        ['ㅈ', 'j', '지읒', 'jieut'], ['ㅉ', 'jj', '쌍지읒', 'ssang-jieut'], ['ㅊ', 'ch', '치읓', 'chieut'],
        ['ㅋ', 'k', '키읔', 'kieuk'], ['ㅌ', 't', '티읕', 'tieut'], ['ㅍ', 'p', '피읖', 'pieup'],
        ['ㅎ', 'h', '히읗', 'hieut'],
    ];

    /** Vowels in Unicode order. */
    private const VOWELS = [
        ['ㅏ', 'a'], ['ㅐ', 'ae'], ['ㅑ', 'ya'], ['ㅒ', 'yae'], ['ㅓ', 'eo'], ['ㅔ', 'e'], ['ㅕ', 'yeo'],
        ['ㅖ', 'ye'], ['ㅗ', 'o'], ['ㅘ', 'wa'], ['ㅙ', 'wae'], ['ㅚ', 'oe'], ['ㅛ', 'yo'], ['ㅜ', 'u'],
        ['ㅝ', 'wo'], ['ㅞ', 'we'], ['ㅟ', 'wi'], ['ㅠ', 'yu'], ['ㅡ', 'eu'], ['ㅢ', 'ui'], ['ㅣ', 'i'],
    ];

    private const BASIC_CONSONANTS = ['ㄱ', 'ㄴ', 'ㄷ', 'ㄹ', 'ㅁ', 'ㅂ', 'ㅅ', 'ㅇ', 'ㅈ', 'ㅊ', 'ㅋ', 'ㅌ', 'ㅍ', 'ㅎ'];
    private const DOUBLE_CONSONANTS = ['ㄲ', 'ㄸ', 'ㅃ', 'ㅆ', 'ㅉ'];
    private const BASIC_VOWELS = ['ㅏ', 'ㅑ', 'ㅓ', 'ㅕ', 'ㅗ', 'ㅛ', 'ㅜ', 'ㅠ', 'ㅡ', 'ㅣ'];
    private const COMPOUND_VOWELS = ['ㅐ', 'ㅒ', 'ㅔ', 'ㅖ', 'ㅘ', 'ㅙ', 'ㅚ', 'ㅝ', 'ㅞ', 'ㅟ', 'ㅢ'];

    public function index()
    {
        $init = [];
        foreach (self::INITIALS as $i => [$j, $r, $name, $nameR]) {
            $init[$j] = ['i' => $i, 'roma' => $r, 'name' => $name, 'name_roma' => $nameR];
        }
        $vow = [];
        foreach (self::VOWELS as $i => [$j, $r]) {
            $vow[$j] = ['i' => $i, 'roma' => $r];
        }

        // a syllable block is 0xAC00 + (initial × 21 + vowel) × 28 + final
        $syllable = static fn (string $c, string $v, int $final = 0): string => mb_chr(0xAC00 + ($init[$c]['i'] * 21 + $vow[$v]['i']) * 28 + $final, 'UTF-8');

        $grid = function (array $vowels) use ($init, $vow, $syllable): array {
            $rows = [];
            foreach ([...self::BASIC_CONSONANTS, ...self::DOUBLE_CONSONANTS] as $c) {
                foreach ($vowels as $v) {
                    $rows[$c][] = [$syllable($c, $v), $init[$c]['roma'] . $vow[$v]['roma']];
                }
            }

            return $rows;
        };

        $pick = static fn (array $keys, array $from) => array_map(static fn ($k) => [$k] + $from[$k], $keys);

        // batchim: every final consonant collapses to one of seven sounds; shown on 가
        $finals = [
            ['k', [1 => 'ㄱ', 24 => 'ㅋ', 2 => 'ㄲ']],
            ['n', [4 => 'ㄴ']],
            ['t', [7 => 'ㄷ', 19 => 'ㅅ', 20 => 'ㅆ', 22 => 'ㅈ', 23 => 'ㅊ', 25 => 'ㅌ', 27 => 'ㅎ']],
            ['l', [8 => 'ㄹ']],
            ['m', [16 => 'ㅁ']],
            ['p', [17 => 'ㅂ', 26 => 'ㅍ']],
            ['ng', [21 => 'ㅇ']],
        ];
        $batchim = [];
        foreach ($finals as [$sound, $letters]) {
            $examples = [];
            foreach ($letters as $index => $jamo) {
                $examples[] = [$jamo, $syllable('ㄱ', 'ㅏ', $index)];
            }
            $batchim[] = ['sound' => $sound, 'examples' => $examples, 'roma' => 'ga' . $sound];
        }

        return view('hangul', [
            'basicConsonants'  => $pick(self::BASIC_CONSONANTS, $init),
            'doubleConsonants' => $pick(self::DOUBLE_CONSONANTS, $init),
            'basicVowels'      => $pick(self::BASIC_VOWELS, $vow),
            'compoundVowels'   => $pick(self::COMPOUND_VOWELS, $vow),
            'basicVowelKeys'   => self::BASIC_VOWELS,
            'compoundVowelKeys' => self::COMPOUND_VOWELS,
            'vow'              => $vow,
            'basicGrid'        => $grid(self::BASIC_VOWELS),
            'compoundGrid'     => $grid(self::COMPOUND_VOWELS),
            'batchim'          => $batchim,
        ]);
    }
}
