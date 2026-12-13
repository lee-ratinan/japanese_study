<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Thai &amp; RTGS+<?= $this->endSection() ?>
<?= $this->section('head') ?><?= reading_font_link() ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$classInfo = [
    'mid'  => ['Mid class', 'อักษรกลาง', 'Tone follows the marks most simply. The only class that takes all four marks.'],
    'high' => ['High class', 'อักษรสูง', 'A syllable with no mark and a long vowel or open ending is said with a rising tone.'],
    'low'  => ['Low class', 'อักษรต่ำ', 'The largest class. Its marks give one tone higher than you might expect: ่ falling, ้ high.'],
];

$consonant = function (array $c): string {
    [$l, $init, $final, $ipaInit, $ipaFinal] = $c;
    $old = ! empty($c[5]);
    $finalTxt = $final === '' ? 'not used as a final' : "final -$final /$ipaFinal/";
    $line = static fn (string $a, string $b, string $cls) => '<span class="' . $cls . '"><span>' . $a . '</span><span class="sep" aria-hidden="true">|</span>'
        . ($b === '' ? '<span class="no-final">–</span>' : '<span>' . $b . '</span>') . '</span>';

    return '<li' . ($old ? ' class="old" title="Obsolete, no longer used"' : '') . '><button type="button" class="kana" data-say="' . esc($l . 'อ', 'attr') . '" aria-label="' . esc("$l, initial $init /$ipaInit/, $finalTxt" . ($old ? ', obsolete' : ''), 'attr') . '">'
        . '<span class="pair" lang="th"><span class="glyph">' . esc($l) . '</span></span>'
        . $line(esc($init), $final === '' ? '' : '-' . esc($final), 'roma rtgs')
        . $line('/' . esc($ipaInit) . '/', $ipaFinal === '' ? '' : '/' . esc($ipaFinal) . '/', 'ipa rtgs-ipa')
        . '</button></li>';
};

// RTGS+ written from shorthand, inside a span the RTGS+ toggle can hide
$rp = fn (string $s) => '<i class="rp">' . esc(rtgs_plus($s)) . '</i>';

$vowel = fn (string $form, string $roma, string $label) =>
    '<button type="button" class="kana" data-say="' . esc($form, 'attr') . '" aria-label="' . esc("$form, $roma, $label", 'attr') . '">'
    . '<span class="pair" lang="th"><span class="glyph">' . esc($form) . '</span></span>'
    . '<span class="roma">' . esc($roma) . '</span></button>';

$contour = function (array $pitch): string {
    $y = static fn (int $p) => 44 - $p * 8;
    $lines = '';
    foreach ([1, 2, 3, 4, 5] as $p) {
        $lines .= '<line x1="2" x2="38" y1="' . $y($p) . '" y2="' . $y($p) . '" class="lvl"/>';
    }
    // spread the points evenly from x=6 to x=34; three points are joined by a smooth curve
    $n = count($pitch);
    $pts = [];
    foreach ($pitch as $i => $p) {
        $pts[] = [6 + 28 * $i / ($n - 1), $y($p)];
    }
    if ($n === 3) {
        // quadratic curve through the middle point: control = 2·mid − (start + end) / 2
        $cx = 2 * $pts[1][0] - ($pts[0][0] + $pts[2][0]) / 2;
        $cy = 2 * $pts[1][1] - ($pts[0][1] + $pts[2][1]) / 2;
        $d = "M{$pts[0][0]} {$pts[0][1]} Q{$cx} {$cy} {$pts[2][0]} {$pts[2][1]}";
    } else {
        $d = "M{$pts[0][0]} {$pts[0][1]} L{$pts[1][0]} {$pts[1][1]}";
    }

    return '<svg class="contour" viewBox="0 0 40 40" aria-hidden="true">' . $lines
        . '<path d="' . $d . '" class="pitch"/></svg>';
};
?>
<div class="kana-page jyut-page thai-page">
    <div class="head-row mb-3">
        <div>
            <a class="back-link" href="<?= base_url('reference') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Reference</a>
            <h1 class="mb-1">Thai &amp; RTGS+ <small lang="th" class="text-quiet fw-normal">อักษรไทย</small></h1>
            <p class="lede">The Thai alphabet in <b>RTGS+</b>: the official Royal Thai General System, plus IPA, <b>c</b> for จ, <b>ɔ</b> for ออ, tone marks and long vowels, so the spelling tells you how to say it. Tap any letter to hear it.</p>
        </div>
    </div>

    <div class="kana-tools mb-4" role="group" aria-label="Show or hide">
        <span class="text-quiet small me-1">Show</span>
        <input type="checkbox" class="btn-check" id="show-glyph" data-hide="no-glyph" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-glyph"><span lang="th">ก</span> Thai</label>
        <input type="checkbox" class="btn-check" id="show-jp" data-hide="no-jp" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-jp">Aa RTGS+</label>
        <span class="text-quiet small ms-1 hide-tip">Hidden ones show while you hold or hover a card.</span>
    </div>

    <nav class="kana-jump mb-4" aria-label="Sections">
        <a href="#consonants">Consonants</a>
        <a href="#clusters">Clusters</a>
        <a href="#vowels">Vowels</a>
        <a href="#vowel-finals">Vowels + finals</a>
        <a href="#tones">Tones</a>
        <a href="#tone-rules">Tone rules</a>
        <a href="#rtgs">How RTGS+ works</a>
        <a href="#copy-vowels">Copy vowels</a>
    </nav>

    <section id="chart-sheet" class="kana-sheet thai-sheet" data-voice="th-TH" data-store="thai-hidden" style="--glyph: var(--l-th)">
        <div class="kana-sec" id="consonants">
            <h2 class="sec">Consonants <span lang="th">พยัญชนะ</span> <small><?= $rp("ph'yanch'na3") ?> · 44</small></h2>
            <p class="kana-note mt-0 mb-2">Each card shows the RTGS+ sound at the <b>start</b> and <b>end</b> of a syllable, <b>d | -t</b>, with the IPA under it. A letter's <b>class</b> decides the tone of a syllable it begins.</p>
            <?php foreach ($consonants as $class => $list): ?>
                <h3 class="sub"><?= esc($classInfo[$class][0]) ?> <small lang="th"><?= esc($classInfo[$class][1]) ?></small> <small>· <?= count($list) ?></small></h3>
                <ul class="kana-list jamo-list thai-letters list-unstyled">
                    <?php foreach ($list as $c): ?><?= $consonant($c) ?><?php endforeach ?>
                </ul>
                <p class="kana-note mt-2"><?= esc($classInfo[$class][2]) ?></p>
            <?php endforeach ?>
            <p class="kana-note">ฃ and ฅ (faded) are obsolete. อ is a silent carrier for a vowel at the start of a syllable. At the end of a syllable, consonants collapse to just <b>-k -t -p -n -m -ng</b>, plus ย and ว, which close a vowel as <b>-i</b> and <b>-o</b>. Final stops are unreleased, shown in IPA as <span class="rd">/k̚ t̚ p̚/</span>.</p>
        </div>

        <div class="kana-sec" id="clusters">
            <h2 class="sec">Consonant clusters <span lang="th">อักษรควบกล้ำ</span> <small><?= $rp('a1ksɔ_4n khu_2ap kla2m') ?></small></h2>
            <p class="kana-note mt-0 mb-3">Two consonants can start a syllable together, with no vowel between them. The second one is only ever <b>r</b>, <b>l</b> or <b>w</b>. The first consonant's class sets the tone: <span lang="th">ขวา</span> is rising because ข is high class.</p>
            <div class="kana-scroll">
                <table class="kana-grid cluster-grid">
                    <caption class="visually-hidden">Thai consonant clusters</caption>
                    <thead><tr><th scope="col"><span class="visually-hidden">First consonant</span></th><th scope="col">+ r</th><th scope="col">+ l</th><th scope="col">+ w</th></tr></thead>
                    <tbody>
                        <?php foreach ($clusters as $first => $cells): ?>
                            <tr>
                                <th scope="row"><span class="jamo-h"><?= esc($first) ?></span></th>
                                <?php foreach (['r', 'l', 'w'] as $second): $c = $cells[$second] ?? null; ?>
                                    <?php if (! $c): ?>
                                        <td class="empty" aria-hidden="true"></td>
                                    <?php else: [$spell, $word, $plus, $mean] = $c; ?>
                                        <td><button type="button" class="kana" data-say="<?= esc($word, 'attr') ?>" aria-label="<?= esc("$spell, $first$second, as in $word " . rtgs_plus($plus) . ", $mean", 'attr') ?>">
                                            <span class="pair" lang="th"><span class="glyph"><?= esc($spell) ?></span></span>
                                            <span class="roma"><?= esc($first . $second) ?></span>
                                            <span class="name"><span lang="th"><?= esc($word) ?></span> <span class="roma"><?= esc(rtgs_plus($plus)) ?></span> <?= esc($mean) ?></span>
                                        </button></td>
                                    <?php endif ?>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note">Some spellings look like clusters but are not. ทร, and ร after จ ซ ศ ส, are said as one sound: <span lang="th">ทราย</span> <?= $rp('sa_i') ?> sand, <span lang="th">จริง</span> <?= $rp('cing') ?> true, <span lang="th">สร้าง</span> <?= $rp('sa_2ng') ?> build. Loanwords add more, such as <span lang="th">ฟรี</span> <?= $rp('fri_') ?> free.</p>
        </div>

        <div class="kana-sec" id="vowels">
            <h2 class="sec">Vowels <span lang="th">สระ</span> <small><?= $rp("s'ra1") ?></small></h2>
            <p class="kana-note mt-0 mb-3">Vowels are written before, after, above or below the consonant, shown here on อ. RTGS+ marks a long vowel with a bar: <b>a</b> short, <b>ā</b> long. On a two-letter vowel the bar goes on the first letter: <b>ūe</b>, <b>īa</b>.</p>
            <div class="vowel-cols">
                <?php foreach (array_chunk($pairs, 6) as $half => $chunk): ?>
                    <table class="kana-grid thai-vowels">
                        <caption class="visually-hidden">Thai vowels, short and long, part <?= $half + 1 ?></caption>
                        <thead><tr><th scope="col"><span class="visually-hidden">Sound</span></th><th scope="col">short</th><th scope="col">long</th></tr></thead>
                        <tbody>
                            <?php foreach ($chunk as [$short, $long, $roma, $ipa]): ?>
                                <tr>
                                    <th scope="row"><span class="jamo-h"><?= esc($roma) ?></span><span class="ipa">[<?= esc($ipa) ?>]</span></th>
                                    <td><?= $vowel($short, $roma, 'short') ?></td>
                                    <td><?= $vowel($long, rtgs_plus(mb_substr($roma, 0, 1) . '_' . mb_substr($roma, 1)), 'long') ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                <?php endforeach ?>
            </div>
            <h3 class="sub">Other vowels</h3>
            <ul class="kana-list jamo-list list-unstyled">
                <?php foreach ($extra as [$form, $roma, $what]): ?>
                    <li<?= $what === 'obsolete' ? ' class="old"' : '' ?>><?= $vowel($form, rtgs_plus($roma), rtgs_plus($what)) ?></li>
                <?php endforeach ?>
            </ul>
            <p class="kana-note">อำ ใอ ไอ เอา count as short. Some vowels change shape when a final consonant follows; see <a href="#vowel-finals">vowels with finals</a>.</p>
        </div>

        <div class="kana-sec" id="vowel-finals">
            <h2 class="sec">Vowels with final consonants</h2>
            <p class="kana-note mt-0 mb-3">When a final consonant closes the syllable, some vowels are written differently. Each row shows the vowel on ก, then with a final น (or ย where noted), then a real word. <b>Highlighted</b> rows change shape; the rest simply add the final.</p>
            <div class="kana-scroll">
                <table class="vf-table">
                    <caption class="visually-hidden">How Thai vowels are written before a final consonant</caption>
                    <thead><tr><th scope="col">Vowel</th><th scope="col">Open</th><th scope="col"><span class="visually-hidden">becomes</span></th><th scope="col">With a final</th><th scope="col">Example</th></tr></thead>
                    <tbody>
                        <?php foreach ($vowelFinals as $row): [$v, $open, $closed, $word, $plus, $mean, $changes] = $row; $when = $row[7] ?? null; ?>
                            <tr<?= $changes ? ' class="changes"' : '' ?>>
                                <th scope="row"><span class="rp"><?= esc(rtgs_plus($v)) ?></span><?php if ($when): ?><small class="vf-when" lang="th"><?= esc($when) ?></small><?php endif ?><?php if ($changes): ?><span class="visually-hidden">, changes shape</span><?php endif ?></th>
                                <td lang="th" class="vf-form"><?= esc($open) ?></td>
                                <td class="vf-arrow" aria-hidden="true">→</td>
                                <td lang="th" class="vf-form vf-closed"><?= esc($closed) ?></td>
                                <td><button type="button" class="kana vf-ex" data-say="<?= esc($word, 'attr') ?>" aria-label="<?= esc($word . ', ' . rtgs_plus($plus) . ', ' . $mean, 'attr') ?>">
                                    <span class="pair" lang="th"><span class="glyph"><?= esc($word) ?></span></span>
                                    <span class="roma"><?= esc(rtgs_plus($plus)) ?></span>
                                    <span class="vf-mean"><?= esc($mean) ?></span>
                                </button></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <ul class="rule-list mt-3">
                <li><b>Short a</b> <span lang="th">-ะ</span> becomes <span lang="th">-ั-</span>, and <b>ūa</b> <span lang="th">-ัว</span> drops the <span lang="th">ั</span>: <span lang="th">กัน</span> <?= $rp('kan') ?>, <span lang="th">สวน</span> <?= $rp('su_4an') ?>.</li>
                <li><b>Short e, ae and ɔ</b> lose their ะ and take the short mark <span lang="th">◌็</span>: <span lang="th">เป็น</span> <?= $rp('pen') ?>, <span lang="th">แข็ง</span> <?= $rp('khae4ng') ?>, <span lang="th">ล็อก</span> <?= $rp('lɔ3k') ?>.</li>
                <li><b>Short o</b> is not written at all: <span lang="th">คน</span> <?= $rp('khon') ?>. Two consonants with no vowel between them are read this way.</li>
                <li><b>ūe</b> drops its อ: <span lang="th">ยืน</span> <?= $rp('yu_en') ?>. <b>ōe</b> becomes <span lang="th">เ-ิ-</span> (<span lang="th">เดิน</span> <?= $rp('do_en') ?>), except before ย, where it is just <span lang="th">เ-ย</span>: <span lang="th">เลย</span> <?= $rp('lo_ei') ?>.</li>
            </ul>
        </div>

        <div class="kana-sec" id="tones">
            <h2 class="sec">Tones <span lang="th">วรรณยุกต์</span> <small><?= $rp("wann'yu3k") ?> · 5</small></h2>
            <ul class="kana-list tone-list thai-tones list-unstyled">
                <?php foreach ($tones as [$name, $thaiName, $pitch, $ex, $mean, $mark, $plus]): ?>
                    <li><button type="button" class="kana" data-say="<?= esc($ex, 'attr') ?>" aria-label="<?= esc("$name tone: $ex, " . rtgs_plus($plus) . ", $mean", 'attr') ?>">
                        <span class="tone-n"><?= esc($name) ?> <span class="tone-mark"><?= esc(rtgs_plus('a' . substr($plus, 3))) ?></span></span>
                        <?= $contour($pitch) ?>
                        <span class="tone-how"><span lang="th"><?= esc($thaiName) ?></span> · <?= implode('', $pitch) ?></span>
                        <span class="pair" lang="th"><span class="glyph"><?= esc($ex) ?></span></span>
                        <span class="name"><span class="roma tone-rp"><?= esc(rtgs_plus($plus)) ?></span> <?= esc($mean) ?></span>
                    </button></li>
                <?php endforeach ?>
            </ul>
            <p class="kana-note">Plain RTGS writes all five words as <i class="rd">pa</i>. <b>RTGS+ marks the tone on the vowel</b>: none for mid, <b>à</b> low, <b>â</b> falling, <b>á</b> high, <b>ǎ</b> rising. On a long vowel the tone sits above the bar: <?= $rp('pa_1') ?>.</p>
        </div>

        <div class="kana-sec" id="tone-rules">
            <h2 class="sec">Tone rules</h2>
            <p class="kana-note mt-0 mb-3">The tone comes from the class of the first consonant, the syllable type and the tone mark. Find the row for the class, then the column that lists the syllable. A <b>live</b> syllable ends in a long vowel or in -m -n -ng -i -o; a <b>dead</b> one ends in a short vowel or in -k -t -p.</p>
            <?php
            $toneMark = ['mid' => 'a', 'low' => 'a1', 'falling' => 'a2', 'high' => 'a3', 'rising' => 'a4'];
            $cond = [
                'live'       => ['Live', 'no mark'],
                'dead'       => ['Dead', 'no mark'],
                'dead-short' => ['Dead', 'short vowel'],
                'dead-long'  => ['Dead', 'long vowel'],
                'ek'         => ['◌่', 'ma3i e_1k'],
                'tho'        => ['◌้', 'ma3i tho_'],
                'tri'        => ['◌๊', 'ma3i tri_'],
                'chattawa'   => ['◌๋', "ma3i ca1tt'wa_"],
            ];
            ?>
            <div class="kana-scroll">
                <table class="tone-rules">
                    <caption class="visually-hidden">Thai tone rules: which syllables of each class come out in each tone</caption>
                    <thead>
                        <tr>
                            <th scope="col">Class</th>
                            <?php foreach ($toneMark as $tone => $mark): ?>
                                <th scope="col" class="h-<?= $tone ?>"><?= ucfirst($tone) ?><small class="rp"><?= esc(rtgs_plus($mark)) ?></small></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rules as $class => $byTone): ?>
                            <tr>
                                <th scope="row"><?= esc($classInfo[$class][0]) ?></th>
                                <?php foreach ($byTone as $tone => $conds): ?>
                                    <?php if (! $conds): ?>
                                        <td class="none"><span class="visually-hidden">none</span>–</td>
                                    <?php else: ?>
                                        <td class="t-<?= $tone ?>">
                                            <?php foreach ($conds as $k): [$top, $sub] = $cond[$k]; $isMark = str_starts_with($top, '◌'); ?>
                                                <span class="rule-chip">
                                                    <?php if ($isMark): ?><span lang="th" class="chip-mark"><?= $top ?></span><span class="rp"><?= esc(rtgs_plus($sub)) ?></span>
                                                    <?php else: ?><b><?= $top ?></b><small><?= esc($sub) ?></small><?php endif ?>
                                                </span>
                                            <?php endforeach ?>
                                        </td>
                                    <?php endif ?>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note">A silent ห in front of a low-class ง ญ น ม ย ร ล ว makes it high class: <span lang="th">หมา</span> <?= $rp('ma_4') ?>, dog, is rising. A silent อ makes ย mid class in four words, such as <span lang="th">อยู่</span> <?= $rp('yu_1') ?>.</p>
        </div>

        <div class="kana-sec" id="rtgs">
            <h2 class="sec">How RTGS+ works</h2>
            <p class="kana-note mt-0 mb-3">RTGS+ is plain RTGS with a few additions. Strip the marks, turn <span class="rd">'</span> back into a vowel, <span class="rd">c</span> into <span class="rd">ch</span> and <span class="rd">ɔ</span> into <span class="rd">o</span>, and you have the official spelling again.</p>
            <ul class="rule-list">
                <li><b>IPA for every consonant</b>, at the start and end of a syllable, as on the cards above.</li>
                <li><b>c for จ.</b> RTGS writes จ and ฉ ช ฌ all as ch, though only the last three have a puff of air. RTGS+ keeps ch for those and uses <b>c</b> for จ: <span lang="th">จาน</span> <?= $rp('ca_n') ?> plate, <span lang="th">ช้าง</span> <?= $rp('cha_3ng') ?> elephant.</li>
                <li><b>ɔ for ออ and เอาะ.</b> RTGS writes them as o, the same as โอ. RTGS+ keeps <span class="rd">o</span> for โอ <span class="rd">[o]</span> and uses <b>ɔ</b> for the open <span class="rd">[ɔ]</span>: <span lang="th">โต</span> <?= $rp('to_') ?> grow up, <span lang="th">ตอ</span> <?= $rp('tɔ_') ?> stump.</li>
                <li><b>Tone marks</b> on the vowel: mid has none, low <b>à</b>, falling <b>â</b>, high <b>á</b>, rising <b>ǎ</b>. <span lang="th">ข้าว</span> rice is <?= $rp('kha_2o') ?> and <span lang="th">ขาว</span> white is <?= $rp('kha_4o') ?>; plain RTGS writes both as <i class="rd">khao</i>.</li>
                <li><b>Long vowels</b> get a bar: <?= $rp('a_ i_ u_e u_ e_ a_e o_ ɔ_ o_e i_a u_ea u_a') ?>. Short vowels get nothing. The tone mark goes above the bar.</li>
                <li><b>Half syllables</b>: when a short, unwritten a links two consonants, RTGS+ writes <b>'</b> instead of the vowel: <span lang="th">สว่าง</span> <?= $rp("s'wa_1ng") ?> bright, <span lang="th">ขนม</span> <?= $rp("kh'no4m") ?> snack, <span lang="th">ตลาด</span> <?= $rp("t'la_1t") ?> market.</li>
                <li><b>A space between words.</b> Thai writes a sentence without spaces; RTGS+ puts one between each word, and the syllables of a word are written together: <span lang="th">ฉันไปโรงเรียน</span> <?= $rp('cha4n pai ro_ngri_an') ?>, I go to school.</li>
                <li><b>A hyphen between two glottal stops.</b> A short open syllable ends in a catch, <span class="rd">[ʔ]</span>, and a syllable starting with อ begins with one. When the two meet inside a word, RTGS+ writes <b>-</b> between them: <span lang="th">สะอาด</span> <?= $rp('sa1-a_1t') ?> clean. Elsewhere the syllables just join: <span lang="th">กระเป๋า</span> <?= $rp('kra1pa4o') ?> bag.</li>
            </ul>
            <h3 class="sub">Kept from RTGS</h3>
            <ul class="rule-list">
                <li><b>h means a puff of air</b>, not a new sound: <b>ph</b> is a breathy p, <b>th</b> a breathy t. <span lang="th">ภูเก็ต</span> is <?= $rp('phu_ke1t') ?>, "poo-ket".</li>
                <li><b>ue</b> is the unrounded u <span class="rd">[ɯ]</span> (<span lang="th">มือ</span> <?= $rp('mu_e') ?>, hand) and <b>oe</b> the vowel in <span lang="th">เธอ</span> <?= $rp('tho_e') ?>, you.</li>
                <li>Silent letters under the cancel mark <span lang="th">◌์</span> are left out: <span lang="th">จันทร์</span> is <?= $rp('can') ?>.</li>
            </ul>
        </div>
    </section>
        <div class="kana-sec" id="copy-vowels">
            <h2 class="sec">Copy vowels</h2>
            <p class="kana-note mt-0 mb-3">Tone marks and macrons are hard to type. Tap a vowel to copy it, then paste it into your notes. In each tone, the first column is short and the second is long.</p>
            <?php
            $toneCols = [['Mid', '', 'mid'], ['Low', '1', 'low'], ['Falling', '2', 'falling'], ['High', '3', 'high'], ['Rising', '4', 'rising']];
            ?>
            <div class="kana-scroll">
                <table class="copy-table">
                    <caption class="visually-hidden">RTGS+ vowels with tone marks, short and long, tap to copy</caption>
                    <thead>
                        <tr><th scope="col" rowspan="2"><span class="visually-hidden">Vowel</span></th>
                            <?php foreach ($toneCols as [$label, , $cls]): ?><th scope="colgroup" colspan="2" class="h-<?= $cls ?>"><?= $label ?></th><?php endforeach ?>
                        </tr>
                        <tr><?php foreach ($toneCols as $t): ?><th scope="col">short</th><th scope="col">long</th><?php endforeach ?></tr>
                    </thead>
                    <tbody>
                        <?php foreach (['a', 'e', 'i', 'o', 'u', 'ɔ'] as $v): ?>
                            <tr>
                                <th scope="row"><?= esc($v) ?></th>
                                <?php foreach ($toneCols as [$label, $d, $cls]): ?>
                                    <?php foreach (['', '_'] as $len): $c = rtgs_plus($v . $len . $d); ?>
                                        <td class="t-<?= $cls ?>"><button type="button" class="copy-v" data-copy="<?= esc($c, 'attr') ?>" aria-label="Copy <?= esc($c, 'attr') ?>, <?= $len ? 'long' : 'short' ?> <?= esc($v, 'attr') ?>, <?= strtolower($label) ?> tone"><?= esc($c) ?></button></td>
                                    <?php endforeach ?>
                                <?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note mb-0" role="status" aria-live="polite" id="copy-status">&nbsp;</p>
        </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/chart.js') ?>?v=1"></script>
<script>
(() => {
    const status = document.getElementById('copy-status');
    let timer;
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.copy-v');
        if (!btn) return;
        const text = btn.dataset.copy;
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const ta = Object.assign(document.createElement('textarea'), { value: text });
            document.body.append(ta); ta.select(); document.execCommand('copy'); ta.remove();
        }
        document.querySelectorAll('.copy-v.copied').forEach(b => b.classList.remove('copied'));
        btn.classList.add('copied');
        status.textContent = 'Copied ' + text;
        clearTimeout(timer);
        timer = setTimeout(() => { btn.classList.remove('copied'); status.innerHTML = '&nbsp;'; }, 1600);
    });
})();
</script>
<?= $this->endSection() ?>
