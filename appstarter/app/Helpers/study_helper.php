<?php

use App\Models\ReferenceModel;

if (! function_exists('lang_name')) {
    function lang_name(string $code): string
    {
        return (new ReferenceModel())->languages()[$code]['name_en'] ?? $code;
    }
}

if (! function_exists('lang_badge')) {
    /** Small coloured language tag. */
    function lang_badge(string $code): string
    {
        $short = ['ja' => '日', 'zh-TW' => '華', 'yue' => '粵', 'ko' => '한', 'haw' => '🏝️', 'th' => 'ท', 'es' => 'ES', 'id' => 'ID'][$code] ?? strtoupper($code);

        return '<span class="lang-badge lang-' . esc($code, 'attr') . '" title="' . esc(lang_name($code), 'attr') . '">' . esc($short) . '</span>';
    }
}

if (! function_exists('pos_label')) {
    function pos_label(?int $posId): string
    {
        $p = (new ReferenceModel())->pos($posId);

        return $p ? $p['name_en'] : '';
    }
}

if (! function_exists('box_badge')) {
    /** Leitner box as a 5-dot meter. */
    function box_badge($box): string
    {
        $box = (int) $box;
        $dots = '';
        for ($i = 1; $i <= 5; $i++) {
            $dots .= '<i class="dot' . ($i <= $box ? ' on' : '') . '"></i>';
        }

        return '<span class="box-meter" title="Box ' . $box . ' of 5">' . $dots . '</span>';
    }
}

if (! function_exists('due_label')) {
    function due_label(?string $dueAt): string
    {
        if (! $dueAt) {
            return '';
        }
        $diff = strtotime($dueAt) - time();
        if ($diff <= 0) {
            return '<span class="text-due">Due now</span>';
        }
        $days = (int) ceil($diff / 86400);

        return '<span class="text-quiet">in ' . $days . ' day' . ($days > 1 ? 's' : '') . '</span>';
    }
}

if (! function_exists('hw')) {
    /** A word set in the headword face, tagged with its language so CJK glyphs pick the right font. */
    function hw(string $text, string $lang, string $class = 'hw'): string
    {
        return '<span class="' . esc($class, 'attr') . '" lang="' . esc($lang, 'attr') . '">' . esc($text) . '</span>';
    }
}

if (! function_exists('due_phrase')) {
    /** "Due now", "Due 3 days ago", "Next review in 2 days" for the review pile. */
    function due_phrase(?string $dueAt): string
    {
        if (! $dueAt) {
            return '';
        }
        $diff = time() - strtotime($dueAt);
        if ($diff >= 0) {
            $days = (int) floor($diff / 86400);

            return $days < 1 ? 'Due now' : 'Due ' . $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        }
        $days = (int) ceil(-$diff / 86400);

        return 'Next review in ' . $days . ' day' . ($days > 1 ? 's' : '');
    }
}

if (! function_exists('strength_bar')) {
    /** A bar split by Leitner box (0 = new or just missed … 5 = known well). */
    function strength_bar(array $boxes, string $title = 'How well you know these words'): string
    {
        $out = '<span class="strength" role="img" aria-label="' . esc($title, 'attr') . ': ';
        $parts = [];
        $segs = '';
        for ($b = 0; $b <= 5; $b++) {
            $n = (int) ($boxes[$b] ?? 0);
            if ($n) {
                $segs .= '<i class="b' . $b . '" style="flex:' . $n . '"></i>';
                $parts[] = $n . ' at level ' . $b;
            }
        }

        return $out . esc(implode(', ', $parts) ?: 'no words', 'attr') . '" title="' . esc($title, 'attr') . '">' . $segs . '</span>';
    }
}

if (! function_exists('avatar_url')) {
    /** URL of a stored profile picture, or null when the user has none. */
    function avatar_url(?string $file): ?string
    {
        return $file ? base_url('avatar/' . rawurlencode($file)) : null;
    }
}

if (! function_exists('ordinal')) {
    /** 1st, 2nd, 3rd, 4th, 11th, 21st... */
    function ordinal(int $n): string
    {
        $s = ['th', 'st', 'nd', 'rd'];
        $v = $n % 100;

        return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
    }
}

if (! function_exists('user_avatar')) {
    /** Round picture for any user: their photo, or their initial on a colour picked from their id. */
    function user_avatar(array $user, string $class = 'avatar'): string
    {
        $tone = ' av-' . ((int) ($user['user_id'] ?? $user['id'] ?? 0) % 6 + 1);
        if ($pic = avatar_url($user['avatar'] ?? null)) {
            return '<span class="' . esc($class, 'attr') . $tone . '" aria-hidden="true"><img src="' . esc($pic, 'attr') . '" alt=""></span>';
        }

        return '<span class="' . esc($class, 'attr') . $tone . '" aria-hidden="true">' . esc(mb_strtoupper(mb_substr((string) ($user['display_name'] ?? '?'), 0, 1))) . '</span>';
    }
}

if (! function_exists('rank_bar')) {
    /**
     * Leaderboard bar: the known-well boxes (that count) first, the rest after, faded.
     * Its length is the user's total words against the longest bar on the board.
     */
    function rank_bar(array $boxes, int $total, int $max, int $rankBox, string $label): string
    {
        $segs = '';
        for ($b = count($boxes) - 1; $b >= 0; $b--) {
            if (! empty($boxes[$b])) {
                $segs .= '<i class="b' . $b . ($b < $rankBox ? ' rest' : '') . '" style="flex:' . (int) $boxes[$b] . '"></i>';
            }
        }
        $w = $max > 0 ? round($total / $max * 100, 1) : 0;

        return '<span class="strength" role="img" style="width:' . $w . '%" aria-label="' . esc($label, 'attr') . '" title="' . esc($label, 'attr') . '">' . $segs . '</span>';
    }
}

if (! function_exists('rtgs_plus')) {
    /**
     * Writes RTGS+ from a plain shorthand, so marks can be typed reliably.
     * After a vowel letter (a e i o u ɔ): "_" makes it long (macron), then 1–4 sets the tone,
     * in the order of the Thai tone marks: 1 low (à), 2 falling (â), 3 high (á), 4 rising (ǎ).
     * No digit is mid. For a two-letter vowel the marks go on the first letter.
     * Example: "s'wa_1ng" → s'wā̀ng, "kha_2o" → khā̂o.
     */
    function rtgs_plus(string $s): string
    {
        $tone = ['1' => "\u{0300}", '2' => "\u{0302}", '3' => "\u{0301}", '4' => "\u{030C}"];
        $out = preg_replace_callback('/([aeiouɔ])(_?)([1-4]?)/u', static fn ($m) => $m[1] . ($m[2] ? "\u{0304}" : '') . ($m[3] ? $tone[$m[3]] : ''), $s);

        return class_exists('Normalizer') ? \Normalizer::normalize($out, \Normalizer::FORM_C) : $out;
    }
}

/**
 * <link> for the Noto Sans file used for every romanized reading and IPA on the reference pages.
 * It is requested with &text= so Google sends one file: a font split by range would put ā and a
 * combining tone mark in different files, and the mark could not stack on the letter.
 */
function reading_font_link(): string {
    // Keep this list short: with too many characters Google ignores &text= and splits the font again.
    // It holds ASCII, the accented letters and IPA used on the pages, and everything rtgs_plus() and
    // pinyin tone marks can produce. Add a character here if a new reading needs it.
    $chars = implode('', range(' ', '~')) . '–→·“”‘’'
        . 'ÀÁÂÈÉÊÌÍÎÒÓÔ×ÙÚÛàáâèéêìíîòóôöùúûüĀāĒēĚěĪīŋŌōœŪūǍǎǏǐǑǒǓǔǕǖǗǘǙǚǛǜ'
        . 'ɐɔɕɛɤɯɵʔʰʷˇˉˊˋː˙ḔḕḖḗṐṑṒṓ'
        . "\u{0300}\u{0301}\u{0302}\u{0304}\u{030C}\u{031A}";
    return '<link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;500;700&amp;display=swap&amp;text='
        . rawurlencode($chars) . '" rel="stylesheet">';
}
