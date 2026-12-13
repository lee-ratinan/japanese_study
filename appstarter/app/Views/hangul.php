<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Hangul<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
// one letter card: the jamo, its romanization, and (for consonants) its name
$letter = function (array $j, ?string $say = null): string {
    $roma = $j['roma'] === '' ? 'silent / ng' : $j['roma'];
    $name = isset($j['name']) ? '<span class="name" lang="ko">' . esc($j['name']) . '</span>' : '';

    return '<li><button type="button" class="kana" data-say="' . esc($say ?? $j['name'] ?? $j[0], 'attr') . '" aria-label="' . esc($j[0] . ', ' . $roma . (isset($j['name']) ? ', called ' . $j['name_roma'] : ''), 'attr') . '">'
        . '<span class="pair" lang="ko"><span class="glyph">' . esc($j[0]) . '</span></span>'
        . '<span class="roma">' . esc($roma) . '</span>' . $name
        . '</button></li>';
};
$vowelSay = fn (string $v) => mb_chr(0xAC00 + (11 * 21 + $vow[$v]['i']) * 28, 'UTF-8'); // with silent ㅇ: 아, 야…

$table = function (array $rows, array $vowelKeys, string $caption) use ($vow): string {
    $out = '<div class="kana-scroll"><table class="kana-grid hangul-grid"><caption class="visually-hidden">' . esc($caption) . '</caption><thead><tr><th scope="col"><span class="visually-hidden">Consonant</span></th>';
    foreach ($vowelKeys as $v) {
        $out .= '<th scope="col"><span lang="ko" class="jamo-h">' . esc($v) . '</span>' . esc($vow[$v]['roma']) . '</th>';
    }
    $out .= '</tr></thead><tbody>';
    foreach ($rows as $c => $cells) {
        $out .= '<tr><th scope="row"><span lang="ko" class="jamo-h">' . esc($c) . '</span></th>';
        foreach ($cells as [$s, $r]) {
            $out .= '<td><button type="button" class="kana" data-say="' . esc($s, 'attr') . '" aria-label="' . esc($s . ', ' . $r, 'attr') . '">'
                . '<span class="pair" lang="ko"><span class="glyph">' . esc($s) . '</span></span>'
                . '<span class="roma">' . esc($r) . '</span></button></td>';
        }
        $out .= '</tr>';
    }

    return $out . '</tbody></table></div>';
};
?>
<div class="kana-page hangul-page">
    <div class="head-row mb-3">
        <div>
            <a class="back-link" href="<?= base_url('reference') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Reference</a>
            <h1 class="mb-1">Hangul <small lang="ko" class="text-quiet fw-normal">한글</small></h1>
            <p class="lede">The 24 basic letters, their doubled and combined forms, and every syllable they build. Tap one to hear it.</p>
        </div>
    </div>

    <div class="kana-tools mb-4" role="group" aria-label="Show or hide">
        <span class="text-quiet small me-1">Show</span>
        <input type="checkbox" class="btn-check" id="show-glyph" data-hide="no-glyph" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-glyph"><span lang="ko">한</span> Hangul</label>
        <input type="checkbox" class="btn-check" id="show-roma" data-hide="no-roma" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-roma">Aa Romanization</label>
        <span class="text-quiet small ms-1 hide-tip">Hidden ones show while you hold or hover a cell.</span>
    </div>

    <nav class="kana-jump mb-4" aria-label="Sections">
        <a href="#consonants">Consonants</a>
        <a href="#vowels">Vowels</a>
        <a href="#syllables">Syllables</a>
        <a href="#compound">Compound-vowel syllables</a>
        <a href="#batchim">Final consonants</a>
    </nav>

    <section id="chart-sheet" class="kana-sheet" data-voice="ko-KR" data-store="hangul-hidden" style="--glyph: var(--l-ko)">
        <div class="kana-sec" id="consonants">
            <h2 class="sec">Consonants <span lang="ko">자음</span> <small>jaeum</small></h2>
            <h3 class="sub">Basic</h3>
            <ul class="kana-list jamo-list list-unstyled"><?php foreach ($basicConsonants as $j): ?><?= $letter($j) ?><?php endforeach ?></ul>
            <h3 class="sub">Double <small>tense</small></h3>
            <ul class="kana-list jamo-list list-unstyled"><?php foreach ($doubleConsonants as $j): ?><?= $letter($j) ?><?php endforeach ?></ul>
            <p class="kana-note">The romanization is the sound at the start of a syllable. ㅇ is silent there and <b>ng</b> at the end. ㄱ ㄷ ㅂ ㅈ sound closer to k t p ch at the start of a word, and ㄹ is <b>l</b> at the end of a syllable.</p>
        </div>

        <div class="kana-sec" id="vowels">
            <h2 class="sec">Vowels <span lang="ko">모음</span> <small>moeum</small></h2>
            <h3 class="sub">Basic</h3>
            <ul class="kana-list jamo-list list-unstyled"><?php foreach ($basicVowels as $j): ?><?= $letter($j, $vowelSay($j[0])) ?><?php endforeach ?></ul>
            <h3 class="sub">Compound</h3>
            <ul class="kana-list jamo-list list-unstyled"><?php foreach ($compoundVowels as $j): ?><?= $letter($j, $vowelSay($j[0])) ?><?php endforeach ?></ul>
            <p class="kana-note">A vowel never stands alone: it is written with a silent ㅇ in front, as in <b lang="ko">아</b> a or <b lang="ko">외</b> oe. ㅐ and ㅔ sound almost the same today, as do ㅙ ㅚ ㅞ.</p>
        </div>

        <div class="kana-sec" id="syllables">
            <h2 class="sec">Syllables <span lang="ko">음절</span> <small>basic vowels</small></h2>
            <?= $table($basicGrid, $basicVowelKeys, 'Syllables with basic vowels') ?>
        </div>

        <div class="kana-sec" id="compound">
            <h2 class="sec">Syllables <small>compound vowels</small></h2>
            <?= $table($compoundGrid, $compoundVowelKeys, 'Syllables with compound vowels') ?>
            <p class="kana-note">Some of these are rare or never used in real words, but every one is a valid block. After a consonant, ㅢ is usually read <b>i</b> (<span lang="ko">희</span> hi).</p>
        </div>

        <div class="kana-sec" id="batchim">
            <h2 class="sec">Final consonants <span lang="ko">받침</span> <small>batchim</small></h2>
            <p class="kana-note mt-0 mb-3">A consonant under the vowel closes the syllable. However it is spelled, it is said as one of seven sounds, shown here on <span lang="ko">가</span>.</p>
            <div class="batchim">
                <?php foreach ($batchim as $b): ?>
                    <div class="batchim-row">
                        <div class="batchim-sound"><b>-<?= esc($b['sound']) ?></b></div>
                        <ul class="list-unstyled">
                            <?php foreach ($b['examples'] as [$jamo, $s]): ?>
                                <li><button type="button" class="kana" data-say="<?= esc($s, 'attr') ?>" aria-label="<?= esc($s . ', final ' . $jamo . ', ' . $b['roma'], 'attr') ?>">
                                    <span class="pair" lang="ko"><span class="glyph"><?= esc($s) ?></span></span>
                                    <span class="roma"><span lang="ko"><?= esc($jamo) ?></span> · <?= esc($b['roma']) ?></span>
                                </button></li>
                            <?php endforeach ?>
                        </ul>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/chart.js') ?>?v=1"></script>
<?= $this->endSection() ?>
