<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Jyutping<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
// a card: the jyutping piece large, then the example syllable and its character (spoken on tap)
$card = fn (string $big, string $sub, string $han, string $jp, string $label = '') =>
    '<li><button type="button" class="kana" data-say="' . esc($han, 'attr') . '" aria-label="' . esc($big . ($sub ? " $sub" : '') . ", as in $han $jp" . ($label ? ", $label" : ''), 'attr') . '">'
    . '<span class="pair"><span class="glyph">' . esc($big) . '</span></span>'
    . ($sub !== '' ? '<span class="ipa">' . esc($sub) . '</span>' : '')
    . '<span class="name"><span class="han" lang="yue">' . esc($han) . '</span> <span class="roma">' . esc($jp) . '</span></span>'
    . '</button></li>';

// a tiny pitch drawing on the 1–5 Chao scale
$contour = function (array $pitch, bool $short = false): string {
    [$a, $b] = $pitch;
    $y = static fn (int $p) => 44 - $p * 8;
    $x2 = $short ? 20 : 34;
    $lines = '';
    foreach ([1, 2, 3, 4, 5] as $p) {
        $lines .= '<line x1="2" x2="38" y1="' . $y($p) . '" y2="' . $y($p) . '" class="lvl"/>';
    }

    return '<svg class="contour" viewBox="0 0 40 40" aria-hidden="true">' . $lines
        . '<line x1="6" x2="' . $x2 . '" y1="' . $y($a) . '" y2="' . $y($b) . '" class="pitch"/></svg>';
};

$tone = fn (array $t, bool $short = false) =>
    '<li><button type="button" class="kana" data-say="' . esc($t[3], 'attr') . '" aria-label="' . esc("Tone {$t[0]}, {$t[1]}, pitch {$t[2][0]}{$t[2][1]}: {$t[3]} {$t[4]}, {$t[5]}", 'attr') . '">'
    . '<span class="tone-n">Tone ' . $t[0] . '</span>'
    . $contour($t[2], $short)
    . '<span class="tone-how">' . esc($t[1]) . ' · ' . $t[2][0] . $t[2][1] . '</span>'
    . '<span class="pair"><span class="glyph">' . esc($t[4]) . '</span></span>'
    . '<span class="name"><span class="han" lang="yue">' . esc($t[3]) . '</span> ' . esc($t[5]) . '</span>'
    . '</button></li>';
?>
<div class="kana-page jyut-page">
    <div class="head-row mb-3">
        <div>
            <a class="back-link" href="<?= base_url('reference') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Reference</a>
            <h1 class="mb-1">Jyutping <small lang="yue" class="text-quiet fw-normal">粵拼</small></h1>
            <p class="lede">The romanization for Cantonese: a syllable is an <b>initial</b>, a <b>final</b> and a <b>tone number</b>, as in <span lang="yue">廣</span> gwong2. Tap any card to hear it.</p>
        </div>
    </div>

    <div class="kana-tools mb-4" role="group" aria-label="Show or hide">
        <span class="text-quiet small me-1">Show</span>
        <input type="checkbox" class="btn-check" id="show-jp" data-hide="no-jp" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-jp">Aa Jyutping</label>
        <input type="checkbox" class="btn-check" id="show-han" data-hide="no-han" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-han"><span lang="yue">字</span> Characters</label>
        <span class="text-quiet small ms-1 hide-tip">Hidden ones show while you hold or hover a card.</span>
    </div>

    <nav class="kana-jump mb-4" aria-label="Sections">
        <a href="#initials">Initials</a>
        <a href="#finals">Finals</a>
        <a href="#tones">Tones</a>
        <a href="#tips">Reading tips</a>
    </nav>

    <section id="chart-sheet" class="kana-sheet" data-voice="zh-HK" data-store="jyutping-hidden" style="--glyph: var(--l-yue)">
        <div class="kana-sec" id="initials">
            <h2 class="sec">Initials <span lang="yue">聲母</span> <small>sing1 mou5</small></h2>
            <?php foreach ($initials as $label => $list): ?>
                <h3 class="sub"><?= esc($label) ?></h3>
                <ul class="kana-list jamo-list list-unstyled">
                    <?php foreach ($list as [$i, $ipa, $han, $jp]): ?>
                        <?= $card($i, "[$ipa]", $han, $jp) ?>
                    <?php endforeach ?>
                </ul>
            <?php endforeach ?>
            <p class="kana-note">A syllable can also start with no initial, as in <span lang="yue">屋</span> uk1 or <span lang="yue">安</span> on1. b d g and p t k differ by a puff of air, not by voicing: <b>b</b> is an unaspirated p.</p>
        </div>

        <div class="kana-sec" id="finals">
            <h2 class="sec">Finals <span lang="yue">韻母</span> <small>wan5 mou5 · <?= $count ?> in all</small></h2>
            <p class="kana-note mt-0 mb-3">A final is a vowel, optionally closed by <b>-i -u</b>, a nasal <b>-m -n -ng</b>, or a stop <b>-p -t -k</b>.</p>
            <div class="kana-scroll">
                <table class="kana-grid jyut-grid">
                    <caption class="visually-hidden">Jyutping finals by vowel and ending</caption>
                    <thead><tr>
                        <th scope="col"><span class="visually-hidden">Vowel</span></th>
                        <?php foreach ($codas as $c => $label): ?><th scope="col"><?= esc($label) ?></th><?php endforeach ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($nuclei as $n => $ipa): ?>
                            <tr>
                                <th scope="row"><span class="jamo-h"><?= esc($n) ?></span><span class="ipa">[<?= esc($ipa) ?>]</span></th>
                                <?php foreach ($codas as $c => $_): $f = $grid[$n][$c] ?? null; ?>
                                    <?php if (! $f): ?>
                                        <td class="empty" aria-hidden="true"></td>
                                    <?php else: ?>
                                        <td<?= $f['rare'] ? ' class="old" title="Colloquial, in a few words only"' : '' ?>><button type="button" class="kana" data-say="<?= esc($f['han'], 'attr') ?>" aria-label="<?= esc($f['final'] . ', as in ' . $f['han'] . ' ' . $f['jp'], 'attr') ?>">
                                            <span class="pair"><span class="glyph"><?= esc($f['final']) ?></span></span>
                                            <span class="name"><span class="han" lang="yue"><?= esc($f['han']) ?></span> <span class="roma"><?= esc($f['jp']) ?></span></span>
                                        </button></td>
                                    <?php endif ?>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <h3 class="sub">Syllabic nasals</h3>
            <ul class="kana-list jamo-list list-unstyled">
                <?php foreach ($nasals as [$f, $han, $jp, $mean]): ?>
                    <?= $card($f, $mean, $han, $jp) ?>
                <?php endforeach ?>
            </ul>
            <p class="kana-note"><b>a</b> is short and only appears before an ending; <b>aa</b> is long. Faded finals (eu, em, ep) are colloquial and appear in only a few words.</p>
        </div>

        <div class="kana-sec" id="tones">
            <h2 class="sec">Tones <span lang="yue">聲調</span> <small>sing1 diu6</small></h2>
            <ul class="kana-list tone-list list-unstyled">
                <?php foreach ($tones as $t): ?><?= $tone($t) ?><?php endforeach ?>
            </ul>
            <h3 class="sub">Entering tones <small>on syllables ending in -p -t -k</small></h3>
            <ul class="kana-list tone-list list-unstyled">
                <?php foreach ($entering as $t): ?><?= $tone($t, true) ?><?php endforeach ?>
            </ul>
            <p class="kana-note">The drawings show pitch from 1 (low) to 5 (high). Syllables ending in -p -t -k are cut short, and only take tones 1, 3 and 6; older charts number these 7, 8 and 9. Tone 1 is also often said falling (53).</p>
        </div>

        <div class="kana-sec" id="tips">
            <h2 class="sec">Reading tips</h2>
            <ul class="rule-list">
                <li><b>j</b> is the English y (<span lang="yue">人</span> jan4); <b>z</b> and <b>c</b> are like dz and ts (<span lang="yue">字</span> zi6, <span lang="yue">菜</span> coi3).</li>
                <li><b>yu</b> is the French u or German ü (<span lang="yue">書</span> syu1). <b>oe</b> and <b>eo</b> are rounded e sounds, as in German ö (<span lang="yue">香</span> hoeng1, <span lang="yue">水</span> seoi2).</li>
                <li>Final <b>-p -t -k</b> are unreleased: the mouth closes but no puff of air follows (<span lang="yue">一</span> jat1).</li>
                <li>Many speakers merge <b>n</b> into <b>l</b> and drop an initial <b>ng</b>, so <span lang="yue">你</span> nei5 is often heard as lei5 and <span lang="yue">我</span> ngo5 as o5. Dictionaries keep the full form.</li>
                <li>Tones are written as numbers after the syllable, never as accent marks.</li>
                <li>Coming from <b>Yale</b> romanization: Yale y = j, ch = c, j = z, eu = oe / eo, and Yale marks low tones with an h.</li>
            </ul>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/chart.js') ?>?v=1"></script>
<?= $this->endSection() ?>
