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
        $short = ['ja' => '日', 'zh-TW' => '華', 'yue' => '粵', 'ko' => '한', 'haw' => '🏝️'][$code] ?? strtoupper($code);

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
            return '<span class="text-due">due now</span>';
        }
        $days = (int) ceil($diff / 86400);

        return '<span class="text-body-secondary">in ' . $days . ' day' . ($days > 1 ? 's' : '') . '</span>';
    }
}
