<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Kana<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
// one kana cell: hiragana and katakana side by side, romaji underneath
$cell = function (?array $k): string {
    if ($k === null) {
        return '<td class="empty" aria-hidden="true"></td>';
    }
    [$h, $kt, $r] = $k;
    $old = ! empty($k[3]);

    return '<td' . ($old ? ' class="old" title="Archaic, no longer used"' : '') . '>'
        . '<button type="button" class="kana" data-say="' . esc($h ?? $kt, 'attr') . '" aria-label="' . esc(($h ? $h . ' ' : '') . $kt . ', ' . $r, 'attr') . '">'
        . '<span class="pair" lang="ja">'
        . ($h !== null ? '<span class="hira">' . esc($h) . '</span>' : '')
        . '<span class="kata">' . esc($kt) . '</span></span>'
        . '<span class="roma">' . esc($r) . '</span>'
        . '</button></td>';
};
$label = fn (string $row) => ['' => '–', 'nn' => 'n'][$row] ?? $row;
$table = function (array $rows, array $cols, string $caption) use ($cell, $label): string {
    $out = '<div class="kana-scroll"><table class="kana-grid"><caption class="visually-hidden">' . esc($caption) . '</caption><thead><tr><th scope="col"><span class="visually-hidden">Consonant</span></th>';
    foreach ($cols as $c) {
        $out .= '<th scope="col">' . esc($c) . '</th>';
    }
    $out .= '</tr></thead><tbody>';
    foreach ($rows as $row => $cells) {
        $out .= '<tr><th scope="row">' . esc($label((string) $row)) . '</th>';
        foreach ($cells as $k) {
            $out .= $cell($k);
        }
        $out .= '</tr>';
    }

    return $out . '</tbody></table></div>';
};
?>
<div class="kana-page">
    <div class="head-row mb-3">
        <div>
            <a class="back-link" href="<?= base_url('reference') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Reference</a>
            <h1 class="mb-1">Hiragana &amp; Katakana</h1>
            <p class="lede">Each sound with its <span class="key-hira">hiragana</span> and <span class="key-kata">katakana</span> side by side. Tap one to hear it.</p>
        </div>
    </div>

    <div class="kana-tools mb-4" role="group" aria-label="Show or hide">
        <span class="text-quiet small me-1">Show</span>
        <input type="checkbox" class="btn-check" id="show-hira" data-hide="no-hira" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-hira">ひ Hiragana</label>
        <input type="checkbox" class="btn-check" id="show-kata" data-hide="no-kata" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-kata">カ Katakana</label>
        <input type="checkbox" class="btn-check" id="show-roma" data-hide="no-roma" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-roma">Aa Romaji</label>
        <span class="text-quiet small ms-1 hide-tip">Hidden ones show while you hold or hover a cell.</span>
    </div>

    <nav class="kana-jump mb-4" aria-label="Sections">
        <a href="#basic">Basic</a>
        <a href="#voiced">Dakuten</a>
        <a href="#combo">Combinations</a>
        <a href="#small">Small kana</a>
        <a href="#extended">Loanword sounds</a>
    </nav>

    <section id="chart-sheet" class="kana-sheet" data-voice="ja-JP" data-store="kana-hidden">
        <div class="kana-sec" id="basic">
            <h2 class="sec">Basic <span lang="ja">五十音</span> <small>gojūon</small></h2>
            <?= $table($basic, $vowels, 'Basic kana') ?>
            <p class="kana-note">は, へ and を are read <b>wa</b>, <b>e</b> and <b>o</b> when used as particles. ゐ ゑ are archaic.</p>
        </div>

        <div class="kana-sec" id="voiced">
            <h2 class="sec">Dakuten &amp; handakuten <span lang="ja">濁音・半濁音</span></h2>
            <?= $table($voiced, $vowels, 'Kana with dakuten and handakuten') ?>
            <p class="kana-note">The <b lang="ja">゛</b> mark voices a sound (k→g, s→z, t→d, h→b); <b lang="ja">゜</b> turns h into p. ぢ and づ are rare; じ and ず are used instead.</p>
        </div>

        <div class="kana-sec" id="combo">
            <h2 class="sec">Combinations <span lang="ja">拗音</span> <small>yōon</small></h2>
            <?= $table($combo, ['ya', 'yu', 'yo'], 'Combination kana') ?>
        </div>

        <div class="kana-sec" id="small">
            <h2 class="sec">Small kana &amp; marks</h2>
            <ul class="kana-list list-unstyled">
                <?php foreach ($small as [$h, $k, $what]): ?>
                    <li><button type="button" class="kana" data-say="" aria-label="<?= esc(trim(($h ?? '') . ' ' . $k) . ', ' . $what, 'attr') ?>">
                        <span class="pair" lang="ja"><?php if ($h !== null): ?><span class="hira"><?= esc($h) ?></span><?php endif ?><span class="kata"><?= esc($k) ?></span></span>
                        <span class="roma"><?= esc($what) ?></span>
                    </button></li>
                <?php endforeach ?>
            </ul>
        </div>

        <div class="kana-sec" id="extended">
            <h2 class="sec">Loanword sounds <small>katakana only</small></h2>
            <ul class="kana-list list-unstyled">
                <?php foreach ($extended as [$k, $r]): ?>
                    <li><button type="button" class="kana" data-say="<?= esc($k, 'attr') ?>" aria-label="<?= esc($k . ', ' . $r, 'attr') ?>">
                        <span class="pair" lang="ja"><span class="kata"><?= esc($k) ?></span></span>
                        <span class="roma"><?= esc($r) ?></span>
                    </button></li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/chart.js') ?>?v=1"></script>
<?= $this->endSection() ?>
