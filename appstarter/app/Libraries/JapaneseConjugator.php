<?php

namespace App\Libraries;

/**
 * Generates the other forms of a Japanese word from its dictionary (jisho) form.
 *
 * Works on the written word and its kana reading at the same time, because the
 * ending is always kana (食べる / たべる → 食べて / たべて). The results are only
 * suggestions to pre-fill the form; the user can correct them before saving.
 *
 * Returned keys match study_form_type.code for language 'ja'.
 */
class JapaneseConjugator
{
    /** u-row kana => [a, i, e, o] rows */
    private const GODAN = [
        'う' => ['わ', 'い', 'え', 'お'],
        'く' => ['か', 'き', 'け', 'こ'],
        'ぐ' => ['が', 'ぎ', 'げ', 'ご'],
        'す' => ['さ', 'し', 'せ', 'そ'],
        'つ' => ['た', 'ち', 'て', 'と'],
        'ぬ' => ['な', 'に', 'ね', 'の'],
        'ぶ' => ['ば', 'び', 'べ', 'ぼ'],
        'む' => ['ま', 'み', 'め', 'も'],
        'る' => ['ら', 'り', 'れ', 'ろ'],
    ];

    /** u-row kana => te-form ending (ta-form swaps て→た, で→だ) */
    private const GODAN_TE = [
        'う' => 'って', 'つ' => 'って', 'る' => 'って',
        'む' => 'んで', 'ぶ' => 'んで', 'ぬ' => 'んで',
        'く' => 'いて', 'ぐ' => 'いで', 'す' => 'して',
    ];

    /**
     * @param string      $conjugation part_of_speech.conjugation: godan|ichidan|irregular|i_adj|na_adj
     * @return array<string, array{form: string, reading: ?string}>
     */
    public function conjugate(string $word, ?string $reading, string $conjugation): array
    {
        $word = trim($word);
        $reading = $reading !== null && trim($reading) !== '' ? trim($reading) : null;

        return match ($conjugation) {
            'godan'     => $this->godan($word, $reading),
            'ichidan'   => $this->ichidan($word, $reading),
            'irregular' => $this->irregular($word, $reading),
            'i_adj'     => $this->iAdjective($word, $reading),
            'na_adj'    => $this->naAdjective($word, $reading),
            default     => [],
        };
    }

    private function godan(string $word, ?string $reading): array
    {
        $last = mb_substr($word, -1);
        if (! isset(self::GODAN[$last])) {
            return [];
        }
        [$a, $i, $e, $o] = self::GODAN[$last];
        $te = self::GODAN_TE[$last];
        // 行く is the one godan く-verb with a って te-form
        $kana = $reading ?? $word;
        if ($last === 'く' && (str_ends_with($kana, 'いく') || str_ends_with($kana, 'ゆく') || str_ends_with($word, '行く'))) {
            $te = 'って';
        }
        $ta = $this->teToTa($te);
        // ある has the irregular negative ない
        $isAru = $kana === 'ある';

        $suffixes = [
            'masu'       => $i . 'ます',
            'te'         => $te,
            'ta'         => $ta,
            'nai'        => $a . 'ない',
            'nakatta'    => $a . 'なかった',
            'potential'  => $e . 'る',
            'volitional' => $o . 'う',
            'ba'         => $e . 'ば',
            'passive'    => $a . 'れる',
            'causative'  => $a . 'せる',
            'imperative' => $e,
        ];
        $out = $this->applySuffixes($word, $reading, 1, $suffixes);
        if ($isAru) {
            $out['nai'] = ['form' => 'ない', 'reading' => 'ない'];
            $out['nakatta'] = ['form' => 'なかった', 'reading' => 'なかった'];
            unset($out['potential'], $out['passive'], $out['causative']);
        }

        return $out;
    }

    private function ichidan(string $word, ?string $reading): array
    {
        if (mb_substr($word, -1) !== 'る') {
            return [];
        }

        return $this->applySuffixes($word, $reading, 1, [
            'masu'       => 'ます',
            'te'         => 'て',
            'ta'         => 'た',
            'nai'        => 'ない',
            'nakatta'    => 'なかった',
            'potential'  => 'られる',
            'volitional' => 'よう',
            'ba'         => 'れば',
            'passive'    => 'られる',
            'causative'  => 'させる',
            'imperative' => 'ろ',
        ]);
    }

    private function irregular(string $word, ?string $reading): array
    {
        // する and compounds (勉強する)
        if (str_ends_with($word, 'する')) {
            return $this->applySuffixes($word, $reading, 2, [
                'masu'       => 'します',
                'te'         => 'して',
                'ta'         => 'した',
                'nai'        => 'しない',
                'nakatta'    => 'しなかった',
                'potential'  => 'できる',
                'volitional' => 'しよう',
                'ba'         => 'すれば',
                'passive'    => 'される',
                'causative'  => 'させる',
                'imperative' => 'しろ',
            ]);
        }

        // 来る / くる: the kanji stays, only the reading of 来 changes (き/こ/く)
        $kuruKanji = str_ends_with($word, '来る');
        $kuruKana = str_ends_with($word, 'くる');
        if (! $kuruKanji && ! $kuruKana) {
            return [];
        }
        $endings = [
            'masu'       => ['き', 'ます'],
            'te'         => ['き', 'て'],
            'ta'         => ['き', 'た'],
            'nai'        => ['こ', 'ない'],
            'nakatta'    => ['こ', 'なかった'],
            'potential'  => ['こ', 'られる'],
            'volitional' => ['こ', 'よう'],
            'ba'         => ['く', 'れば'],
            'passive'    => ['こ', 'られる'],
            'causative'  => ['こ', 'させる'],
            'imperative' => ['こ', 'い'],
        ];
        $wordStem = mb_substr($word, 0, -2);
        $readingStem = $reading !== null && str_ends_with($reading, 'くる') ? mb_substr($reading, 0, -2) : null;
        $out = [];
        foreach ($endings as $key => [$kana, $suffix]) {
            $out[$key] = [
                'form'    => $wordStem . ($kuruKanji ? '来' : $kana) . $suffix,
                'reading' => $readingStem !== null ? $readingStem . $kana . $suffix : null,
            ];
        }

        return $out;
    }

    private function iAdjective(string $word, ?string $reading): array
    {
        if (mb_substr($word, -1) !== 'い') {
            return [];
        }
        // いい (and かっこいい) conjugate from よい; かわいい does not
        $kana = $reading ?? $word;
        if (($kana === 'いい' || str_ends_with($kana, 'っこいい')) && str_ends_with($word, 'いい')) {
            $word = mb_substr($word, 0, -2) . 'よい';
            $reading = $reading !== null ? mb_substr($reading, 0, -2) . 'よい' : null;
        }

        return $this->applySuffixes($word, $reading, 1, [
            'te'      => 'くて',
            'ta'      => 'かった',
            'nai'     => 'くない',
            'nakatta' => 'くなかった',
            'ba'      => 'ければ',
        ]);
    }

    private function naAdjective(string $word, ?string $reading): array
    {
        // allow the word to be stored with or without the trailing な
        $strip = mb_substr($word, -1) === 'な' ? 1 : 0;
        $rStrip = $reading !== null && mb_substr($reading, -1) === 'な' ? 1 : 0;
        $stem = $strip ? mb_substr($word, 0, -1) : $word;
        $rStem = $reading !== null ? ($rStrip ? mb_substr($reading, 0, -1) : $reading) : null;

        $suffixes = [
            'te'      => 'で',
            'ta'      => 'だった',
            'nai'     => 'じゃない',
            'nakatta' => 'じゃなかった',
            'ba'      => 'なら',
        ];
        $out = [];
        foreach ($suffixes as $key => $suffix) {
            $out[$key] = ['form' => $stem . $suffix, 'reading' => $rStem !== null ? $rStem . $suffix : null];
        }

        return $out;
    }

    /** Drop $drop trailing characters from word and reading, then add each suffix. */
    private function applySuffixes(string $word, ?string $reading, int $drop, array $suffixes): array
    {
        $stem = mb_substr($word, 0, -$drop);
        $rStem = $reading !== null ? mb_substr($reading, 0, -$drop) : null;
        $out = [];
        foreach ($suffixes as $key => $suffix) {
            $out[$key] = ['form' => $stem . $suffix, 'reading' => $rStem !== null ? $rStem . $suffix : null];
        }

        return $out;
    }

    private function teToTa(string $te): string
    {
        return mb_substr($te, 0, -1) . (mb_substr($te, -1) === 'で' ? 'だ' : 'た');
    }
}
