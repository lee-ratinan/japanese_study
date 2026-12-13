<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Zhuyin &amp; Pinyin<?= $this->endSection() ?>
<?= $this->section('head') ?><?= reading_font_link() ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
// a card: zhuyin on top, pinyin under it, then a character (spoken on tap) or a short label
$card = function (string $zhuyin, string $pinyin, ?string $han, string $extra = '', string $label = ''): string {
    return '<li><button type="button" class="kana" data-say="' . esc($han ?? '', 'attr') . '" aria-label="' . esc(trim($zhuyin . ', ' . $pinyin . ($han ? ', as in ' . $han : '') . ($label ? ', ' . $label : '')), 'attr') . '">'
        . '<span class="pair" lang="zh-TW"><span class="glyph">' . esc($zhuyin) . '</span></span>'
        . '<span class="roma">' . esc($pinyin) . '</span>'
        . ($han || $extra ? '<span class="name"><span class="han" lang="zh-TW">' . esc($han ?? '') . '</span>' . $extra . '</span>' : '')
        . '</button></li>';
};

$table = function (array $rows, array $cols, string $caption) use ($initialPinyin): string {
    $out = '<div class="kana-scroll"><table class="kana-grid hangul-grid zhuyin-grid" style="min-width:' . (2.5 + count($cols) * 3.6) . 'rem"><caption class="visually-hidden">' . esc($caption) . '</caption><thead><tr><th scope="col"><span class="visually-hidden">Initial</span></th>';
    foreach ($cols as $z => $p) {
        $out .= '<th scope="col"><span lang="zh-TW" class="jamo-h">' . ($z === '' ? '&nbsp;' : esc($z)) . '</span>' . esc($p) . '</th>';
    }
    $out .= '</tr></thead><tbody>';
    foreach ($rows as $init => $cells) {
        $init = (string) $init;
        $out .= '<tr><th scope="row">' . ($init === ''
            ? '<span class="jamo-h">–</span><span class="visually-hidden">no initial</span>'
            : '<span lang="zh-TW" class="jamo-h">' . esc($init) . '</span>' . esc($initialPinyin[$init])) . '</th>';
        foreach (array_keys($cols) as $z) {
            $s = $cells[$z] ?? null;
            if (! $s) {
                $out .= '<td class="empty" aria-hidden="true"></td>';
                continue;
            }
            $out .= '<td><button type="button" class="kana" data-say="' . esc($s['han'], 'attr') . '" aria-label="' . esc($s['zhuyin'] . ', ' . $s['pinyin'] . ', as in ' . $s['han'], 'attr') . '">'
                . '<span class="pair" lang="zh-TW"><span class="glyph">' . esc($s['zhuyin']) . '</span></span>'
                . '<span class="roma">' . esc($s['pinyin']) . '</span>'
                . '<span class="han" lang="zh-TW">' . esc($s['han']) . '</span></button></td>';
        }
        $out .= '</tr>';
    }

    return $out . '</tbody></table></div>';
};
?>
<div class="kana-page hangul-page zhuyin-page">
    <div class="head-row mb-3">
        <div>
            <a class="back-link" href="<?= base_url('reference') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Reference</a>
            <h1 class="mb-1">Zhuyin &amp; Pinyin <small lang="zh-TW" class="text-quiet fw-normal">注音・拼音</small></h1>
            <p class="lede">Mandarin sounds in Taiwan's <b>zhuyin</b> (ㄅㄆㄇ) with the <b>pinyin</b> spelling under each, and a character to hear it by. Tap one to hear it.</p>
        </div>
    </div>

    <div class="kana-tools mb-4" role="group" aria-label="Show or hide">
        <span class="text-quiet small me-1">Show</span>
        <input type="checkbox" class="btn-check" id="show-glyph" data-hide="no-glyph" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-glyph"><span lang="zh-TW">ㄅ</span> Zhuyin</label>
        <input type="checkbox" class="btn-check" id="show-roma" data-hide="no-roma" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-roma">Aa Pinyin</label>
        <input type="checkbox" class="btn-check" id="show-han" data-hide="no-han" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-han"><span lang="zh-TW">字</span> Characters</label>
        <span class="text-quiet small ms-1 hide-tip">Hidden ones show while you hold or hover a cell.</span>
    </div>

    <nav class="kana-jump mb-4" aria-label="Sections">
        <a href="#initials">Initials</a>
        <a href="#finals">Finals</a>
        <a href="#tones">Tones</a>
        <a href="#open">Syllables</a>
        <a href="#with-i">With ㄧ i</a>
        <a href="#with-u">With ㄨ u</a>
        <a href="#with-yu">With ㄩ <span class="rd">ü</span></a>
        <a href="#rules">Pinyin spelling rules</a>
    </nav>

    <section id="chart-sheet" class="kana-sheet" data-voice="zh-TW" data-store="zhuyin-hidden" style="--glyph: var(--l-zh-TW)">
        <div class="kana-sec" id="initials">
            <h2 class="sec">Initials <span lang="zh-TW">聲母</span> <small>shēngmǔ</small></h2>
            <?php foreach ($groups as $label => $members): ?>
                <h3 class="sub"><?= esc($label) ?></h3>
                <ul class="kana-list jamo-list list-unstyled">
                    <?php foreach ($members as $i): ?>
                        <?= $card($i['zhuyin'], $i['pinyin'], $i['han'], ' ' . esc($i['recite']), 'recited as ' . $i['recite']) ?>
                    <?php endforeach ?>
                </ul>
            <?php endforeach ?>
            <p class="kana-note">Each initial is recited with a vowel, as in <span lang="zh-TW">ㄅㄛ</span> bo or <span lang="zh-TW">ㄉㄜ</span> de. The pairs ㄅ/ㄆ, ㄉ/ㄊ, ㄍ/ㄎ… differ by a puff of air, not by voicing: <b>b</b> is an unaspirated p.</p>
        </div>

        <div class="kana-sec" id="finals">
            <h2 class="sec">Finals <span lang="zh-TW">韻母</span> <small>yùnmǔ</small></h2>
            <?php foreach ($finals as $label => $list): ?>
                <h3 class="sub"><?= esc($label) ?></h3>
                <ul class="kana-list jamo-list list-unstyled">
                    <?php foreach ($list as [$z, $p, $alone, $han]): ?>
                        <?= $card($z, $p, $han, $alone !== $p ? ' alone: ' . esc($alone) : '') ?>
                    <?php endforeach ?>
                </ul>
            <?php endforeach ?>
            <p class="kana-note">ㄧ ㄨ ㄩ can stand between an initial and another final, as in <span lang="zh-TW">ㄐㄧㄚ</span> <span class="rd">jia</span> or <span lang="zh-TW">ㄍㄨㄛ</span> <span class="rd">guo</span>. ㄝ <span class="rd">ê</span> almost never stands alone; it appears in ㄧㄝ <span class="rd">ie</span> and ㄩㄝ <span class="rd">üe</span>.</p>
        </div>

        <div class="kana-sec" id="tones">
            <h2 class="sec">Tones <span lang="zh-TW">聲調</span> <small>shēngdiào</small></h2>
            <ul class="kana-list tone-list list-unstyled">
                <?php foreach ($tones as [$mark, $z, $p, $han, $n, $how, $mean]): ?>
                    <li><button type="button" class="kana" data-say="<?= esc($han, 'attr') ?>" aria-label="<?= esc("$n tone, $how: $z, $p, $han, $mean", 'attr') ?>">
                        <span class="tone-n"><?= esc($n) ?> <span class="tone-mark" lang="zh-TW"><?= esc($mark) ?></span></span>
                        <span class="pair" lang="zh-TW"><span class="glyph"><?= esc($z) ?></span></span>
                        <span class="roma"><?= esc($p) ?></span>
                        <span class="name"><span class="han" lang="zh-TW"><?= esc($han) ?></span> <?= esc($mean) ?></span>
                        <span class="tone-how"><?= esc($how) ?></span>
                    </button></li>
                <?php endforeach ?>
            </ul>
            <p class="kana-note">In zhuyin the 1st tone has no mark and the neutral dot goes <b>before</b> the syllable. Two 3rd tones in a row: the first becomes 2nd (<span lang="zh-TW">你好</span> <span class="rd">nǐ hǎo</span> is said <span class="rd">ní hǎo</span>).</p>
        </div>

        <div class="kana-sec" id="open">
            <h2 class="sec">Syllables <small>no medial</small></h2>
            <?= $table($tables['open'], $columns['open'], 'Syllables with no medial') ?>
            <p class="kana-note">In the <b>-i</b> column ㄓ ㄔ ㄕ ㄖ ㄗ ㄘ ㄙ are written alone in zhuyin; pinyin adds an <b>i</b> that is not said like the i in ji: zhi, chi, shi, ri, zi, ci, si.</p>
        </div>

        <div class="kana-sec" id="with-i">
            <h2 class="sec">Syllables with <span lang="zh-TW">ㄧ</span> <small>i</small></h2>
            <?= $table($tables['i'], $columns['i'], 'Syllables with the medial i') ?>
        </div>

        <div class="kana-sec" id="with-u">
            <h2 class="sec">Syllables with <span lang="zh-TW">ㄨ</span> <small>u</small></h2>
            <?= $table($tables['u'], $columns['u'], 'Syllables with the medial u') ?>
        </div>

        <div class="kana-sec" id="with-yu">
            <h2 class="sec">Syllables with <span lang="zh-TW">ㄩ</span> <small>ü</small></h2>
            <?= $table($tables['ü'], $columns['ü'], 'Syllables with the medial ü') ?>
        </div>

        <div class="kana-sec" id="rules">
            <h2 class="sec">Pinyin spelling rules</h2>
            <ul class="rule-list">
                <li>With no initial, <b>i → y</b>, <b>u → w</b>, <b>ü → yu</b>: <span lang="zh-TW">ㄧㄚ</span> <span class="rd">ya</span>, <span lang="zh-TW">ㄨㄛ</span> <span class="rd">wo</span>, <span lang="zh-TW">ㄩㄝ</span> <span class="rd">yue</span>. Alone, <span class="rd">i u ü</span> are <span class="rd">yi</span>, <span class="rd">wu</span>, <span class="rd">yu</span>.</li>
                <li>After <b>j q x</b> (and as <span class="rd">yu</span>), <span class="rd">ü</span> is written <b>u</b>: <span lang="zh-TW">ㄐㄩ</span> <span class="rd">ju</span>, <span lang="zh-TW">ㄒㄩㄝ</span> <span class="rd">xue</span>. Only after <span class="rd">n</span> and <span class="rd">l</span> are the dots kept: <span class="rd">nü</span>, <span class="rd">lü</span>.</li>
                <li>Three finals are shortened after an initial: <span lang="zh-TW">ㄧㄡ</span> <span class="rd">iou</span> → <b>iu</b>, <span lang="zh-TW">ㄨㄟ</span> <span class="rd">uei</span> → <b>ui</b>, <span lang="zh-TW">ㄨㄣ</span> <span class="rd">uen</span> → <b>un</b>.</li>
                <li><span lang="zh-TW">ㄨㄥ</span> is <b>ong</b> after an initial and <b>weng</b> alone; <span lang="zh-TW">ㄩㄥ</span> is <b>iong</b> / <b>yong</b>.</li>
                <li>The tone mark sits on <span class="rd">a</span>, else on <span class="rd">o</span> or <span class="rd">e</span>; in <span class="rd">iu</span> and <span class="rd">ui</span> it goes on the last letter: <span class="rd">liù</span>, <span class="rd">guì</span>.</li>
            </ul>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/chart.js') ?>?v=1"></script>
<?= $this->endSection() ?>
