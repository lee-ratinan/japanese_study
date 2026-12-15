<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Japanese Conjugation<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
// one tappable word: Japanese with furigana, romaji underneath, optional English after it
$word = function (?string $w, string $gloss = '', string $class = ''): string {
    if ($w === null) {
        return '<span class="conj-none" aria-hidden="true">–</span>';
    }
    $reading = ja_reading($w);
    $roma = ja_romaji($reading);

    return '<button type="button" class="kana' . ($class ? ' ' . $class : '') . '" data-say="' . esc(str_replace('|', '', $reading), 'attr') . '" aria-label="' . esc(str_replace('|', ' ', $reading) . ', ' . $roma . ($gloss ? ', ' . $gloss : ''), 'attr') . '">'
        . '<span class="pair" lang="ja"><span class="glyph">' . ja_ruby($w) . '</span></span>'
        . '<span class="roma">' . esc($roma) . '</span>'
        . ($gloss ? '<span class="conj-gloss">' . esc($gloss) . '</span>' : '')
        . '</button>';
};
// Japanese with furigana inside running text
$jp = fn (string $w) => '<span lang="ja" class="jp">' . ja_ruby($w) . '</span>';
?>
<div class="kana-page conj-page">
    <div class="head-row mb-3">
        <div>
            <a class="back-link" href="<?= base_url('reference') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Reference</a>
            <h1 class="mb-1">Japanese Conjugation <small lang="ja" class="text-quiet fw-normal">活用</small></h1>
            <p class="lede">How verbs and adjectives change their endings. Japanese has only three verb groups and two kinds of adjective, and almost every form is a regular change to the end of the word. Tap any word to hear it.</p>
        </div>
    </div>

    <div class="kana-tools mb-4" role="group" aria-label="Show or hide">
        <span class="text-quiet small me-1">Show</span>
        <input type="checkbox" class="btn-check" id="show-glyph" data-hide="no-glyph" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-glyph"><span lang="ja">あ</span> Japanese</label>
        <input type="checkbox" class="btn-check" id="show-furi" data-hide="no-furi" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-furi"><span lang="ja">ふ</span> Furigana</label>
        <input type="checkbox" class="btn-check" id="show-roma" data-hide="no-roma" checked autocomplete="off">
        <label class="btn btn-outline-secondary btn-sm" for="show-roma">Aa Romaji</label>
        <span class="text-quiet small ms-1 hide-tip">Hidden ones show while you hold or hover a word.</span>
    </div>

    <nav class="kana-jump mb-4" aria-label="Sections">
        <a href="#groups">Verb groups</a>
        <a href="#forms">All verb forms</a>
        <a href="#godan">Group 1 endings</a>
        <a href="#te">て &amp; た form</a>
        <a href="#adjectives">Adjectives</a>
        <a href="#exceptions">Exceptions</a>
        <a href="#casual">Casual speech</a>
    </nav>

    <section id="chart-sheet" class="kana-sheet conj-sheet" data-voice="ja-JP" data-store="conj-hidden" style="--glyph: var(--l-ja)">
        <div class="kana-sec" id="groups">
            <h2 class="sec">Verb groups <span lang="ja">動詞のグループ</span></h2>
            <p class="kana-note mt-0 mb-3">Every verb's dictionary form ends in an <b>-u</b> sound. Which group it is in decides how that ending changes.</p>
            <div class="conj-groups">
                <div class="conj-group">
                    <h3 class="sub mt-0">Group 1 <small>· godan, “u-verbs”</small></h3>
                    <p>The last kana moves along its row of the kana chart: <?= $jp('書[か]く') ?> → <?= $jp('書[か]か') ?>ない, <?= $jp('書[か]き') ?>ます, <?= $jp('書[か]け') ?>ば, <?= $jp('書[か]こ') ?>う. It can end in any of <span lang="ja" class="jp">う く ぐ す つ ぬ ぶ む る</span>.</p>
                    <ul class="kana-list conj-list list-unstyled">
                        <li><?= $word('話[はな]す', 'speak') ?></li>
                        <li><?= $word('飲[の]む', 'drink') ?></li>
                        <li><?= $word('帰[かえ]る', 'go home') ?></li>
                    </ul>
                </div>
                <div class="conj-group">
                    <h3 class="sub mt-0">Group 2 <small>· ichidan, “ru-verbs”</small></h3>
                    <p>Ends in <b>-iru</b> or <b>-eru</b>. Drop the <span lang="ja" class="jp">る</span> and add the new ending; the stem never changes: <?= $jp('食[た]べ') ?>ない, <?= $jp('食[た]べ') ?>ます, <?= $jp('食[た]べ') ?>て.</p>
                    <ul class="kana-list conj-list list-unstyled">
                        <li><?= $word('見[み]る', 'see') ?></li>
                        <li><?= $word('起[お]きる', 'get up') ?></li>
                        <li><?= $word('寝[ね]る', 'sleep') ?></li>
                    </ul>
                </div>
                <div class="conj-group">
                    <h3 class="sub mt-0">Group 3 <small>· irregular</small></h3>
                    <p>Only two: <?= $jp('する') ?> and <?= $jp('来[く]る') ?>. Many nouns become verbs with する, and conjugate just like it: <?= $jp('勉強[べんきょう]する') ?> → <?= $jp('勉強[べんきょう]します') ?>.</p>
                    <ul class="kana-list conj-list list-unstyled">
                        <li><?= $word('する', 'do') ?></li>
                        <li><?= $word('来[く]る', 'come') ?></li>
                        <li><?= $word('勉強[べんきょう]する', 'study') ?></li>
                    </ul>
                </div>
            </div>
            <p class="kana-note"><b>Watch out:</b> some Group 1 verbs end in -iru or -eru too, so they look like Group 2: <?= $jp('帰[かえ]る') ?> go home, <?= $jp('入[はい]る') ?> enter, <?= $jp('走[はし]る') ?> run, <?= $jp('知[し]る') ?> know, <?= $jp('切[き]る') ?> cut, <?= $jp('要[い]る') ?> need. The ない form tells them apart: <?= $jp('帰[かえ]らない') ?> (Group 1) but <?= $jp('食[た]べない') ?> (Group 2).</p>
        </div>

        <div class="kana-sec" id="forms">
            <h2 class="sec">All verb forms <span lang="ja">活用表</span> <small>· one verb from each group</small></h2>
            <p class="kana-note mt-0 mb-3">Under each form is how to make it: first for Group 2 (from the dictionary form), then for Group 1. <b>u → a</b> means move the last kana to the a-row: <span lang="ja" class="jp">く → か</span>, <span lang="ja" class="jp">む → ま</span>; a verb ending in <span lang="ja" class="jp">う</span> becomes <span lang="ja" class="jp">わ</span>, as in <?= $jp('買[か]わない') ?>. Group 3 has to be learned as it is.</p>
            <div class="kana-scroll">
                <table class="conj-table">
                    <caption class="visually-hidden">Japanese verb forms for 食べる, 書く, する and 来る</caption>
                    <thead>
                        <tr>
                            <th scope="col">Form</th>
                            <?php foreach ($verbs as [$v, $en, $group]): ?>
                                <th scope="col"><span lang="ja" class="jp"><?= ja_ruby($v) ?></span> <span class="conj-en"><?= esc($en) ?></span><small><?= esc($group) ?></small></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <?php foreach ($forms as $group => $rows): ?>
                        <tbody>
                            <tr class="conj-band"><th scope="colgroup" colspan="5"><?= esc($group) ?></th></tr>
                            <?php foreach ($rows as [$name, $en, $ichi, $go, $cells]): ?>
                                <tr>
                                    <th scope="row">
                                        <span class="conj-form"<?= preg_match('/\p{Hiragana}/u', $name) ? ' lang="ja"' : '' ?>><?= esc($name) ?></span>
                                        <span class="conj-en"><?= esc($en) ?></span>
                                        <?php if ($ichi !== '–'): ?>
                                            <span class="conj-how"><span class="g">2</span><?= esc($ichi) ?></span>
                                            <span class="conj-how"><span class="g">1</span><?= esc($go) ?></span>
                                        <?php endif ?>
                                    </th>
                                    <?php foreach ($cells as $c): ?><td><?= $word($c) ?></td><?php endforeach ?>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    <?php endforeach ?>
                </table>
            </div>
            <p class="kana-note">For Group 2 verbs the potential and the passive look the same: <?= $jp('食[た]べられる') ?> can mean “can eat” or “is eaten”. The potential of <?= $jp('する') ?> is a different verb, <?= $jp('できる') ?>. All the forms ending in る (potential, passive, causative) are new Group 2 verbs, so they conjugate again: <?= $jp('書[か]けない') ?> can't write, <?= $jp('食[た]べさせました') ?> made (someone) eat.</p>
        </div>

        <div class="kana-sec" id="godan">
            <h2 class="sec">Group 1 by ending <span lang="ja">五段動詞</span> <small>· godan, “five rows”</small></h2>
            <p class="kana-note mt-0 mb-3">A Group 1 verb's last kana slides through the five vowels <b>a i u e o</b> of its kana row. Learn one row and you have them all.</p>
            <div class="kana-scroll">
                <table class="conj-table godan-table">
                    <caption class="visually-hidden">Group 1 verbs by their final kana</caption>
                    <thead>
                        <tr>
                            <th scope="col">Ends in</th>
                            <th scope="col">u <small>dictionary</small></th>
                            <th scope="col">a <small>+ ない not</small></th>
                            <th scope="col">i <small>+ ます polite</small></th>
                            <th scope="col">e <small>+ ば if</small></th>
                            <th scope="col">e <small>+ る can</small></th>
                            <th scope="col">o <small>+ う let's</small></th>
                            <th scope="col">て <small>see below</small></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($godan as $end => [$dict, $en, $nai, $masu, $teForm, $ba, $can, $vol]): ?>
                            <tr>
                                <th scope="row"><span lang="ja" class="conj-end"><?= esc($end) ?></span></th>
                                <td><?= $word($dict, $en) ?></td>
                                <?php foreach ([$nai, $masu, $ba, $can, $vol, $teForm] as $c): ?><td><?= $word($c) ?></td><?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note">つ moves through the た row as <span lang="ja" class="jp">た ち つ て と</span>, and す through <span lang="ja" class="jp">さ し す せ そ</span>, which is why the romaji changes (matanai, machimasu). う verbs use <span lang="ja" class="jp">わ</span> for the a-row: <?= $jp('買[か]わない') ?>, never <span lang="ja" class="jp">かあない</span>.</p>
        </div>

        <div class="kana-sec" id="te">
            <h2 class="sec">The て and た forms <span lang="ja">て形・た形</span></h2>
            <p class="kana-note mt-0 mb-3">The て form joins verbs together (<i>eat and then…</i>) and builds many other forms: ている, てください, てもいい. The plain past た is made the same way: swap <span lang="ja" class="jp">て → た</span> and <span lang="ja" class="jp">で → だ</span>. For Group 1 it depends on the last kana:</p>
            <div class="kana-scroll">
                <table class="te-table">
                    <caption class="visually-hidden">How to make the て form</caption>
                    <thead><tr><th scope="col">Ends in</th><th scope="col"><span class="visually-hidden">becomes</span></th><th scope="col">て form</th><th scope="col">Examples</th></tr></thead>
                    <tbody>
                        <?php foreach ($te as [$end, $to, $ex]): ?>
                            <tr<?= $end === '行く' ? ' class="changes"' : '' ?>>
                                <th scope="row" lang="ja"><?= esc($end) ?></th>
                                <td class="te-arrow" aria-hidden="true">→</td>
                                <td lang="ja" class="te-to"><?= esc($to) ?></td>
                                <td><ul class="te-ex list-unstyled">
                                    <?php foreach ($ex as $pair): [$from, $into] = explode('|', $pair); ?>
                                        <li><?= $word($from, '', 'te-from') ?><span class="te-arrow" aria-hidden="true">→</span><?= $word($into) ?></li>
                                    <?php endforeach ?>
                                </ul></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note">To remember Group 1: <b>う つ る → って</b>, <b>む ぶ ぬ → んで</b>, <b>く → いて</b>, <b>ぐ → いで</b>, <b>す → して</b>. <?= $jp('行[い]く') ?> is the only exception. Group 3: <?= $jp('する') ?> → <?= $jp('して') ?>, <?= $jp('来[く]る') ?> → <?= $jp('来[き]て') ?>.</p>
        </div>

        <div class="kana-sec" id="adjectives">
            <h2 class="sec">Adjectives &amp; nouns <span lang="ja">形容詞</span></h2>
            <p class="kana-note mt-0 mb-3"><b>い-adjectives</b> conjugate themselves: drop the last <span lang="ja" class="jp">い</span> and add <span lang="ja" class="jp">くない</span>, <span lang="ja" class="jp">かった</span>, <span lang="ja" class="jp">くて</span>. <b>な-adjectives</b> work like nouns: the ending goes on <span lang="ja" class="jp">だ</span> (the plain “is”) instead. The only difference is that a な-adjective takes <span lang="ja" class="jp">な</span> before a noun, and a noun takes <span lang="ja" class="jp">の</span>.</p>
            <div class="kana-scroll">
                <table class="conj-table adj-table">
                    <caption class="visually-hidden">Adjective and noun forms</caption>
                    <thead>
                        <tr>
                            <th scope="col">Form</th>
                            <?php foreach ($adjCols as [$w, $kind, $en]): ?>
                                <th scope="col"><span lang="ja" class="jp"><?= ja_ruby($w) ?></span> <span class="conj-en"><?= esc($en) ?></span><small><?= esc($kind) ?></small></th>
                            <?php endforeach ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adj as [$name, $en, $cells]): ?>
                            <tr>
                                <th scope="row"><span class="conj-form"><?= esc($name) ?></span><span class="conj-en"><?= esc($en) ?></span></th>
                                <?php foreach ($cells as $c): ?><td><?= $word($c) ?></td><?php endforeach ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note"><?= $jp('いい') ?> borrows its forms from the older word <?= $jp('よい') ?>: <?= $jp('よくない') ?>, <?= $jp('よかった') ?>, never <span lang="ja" class="jp">いくない</span>. <span lang="ja" class="jp">じゃ</span> is the everyday form of <span lang="ja" class="jp">では</span>; write <?= $jp('静[しず]かではありません') ?> for formal text. A few な-adjectives end in い and are easy to mistake for い-adjectives: <?= $jp('きれい') ?> pretty, <?= $jp('嫌[きら]い') ?> disliked. They take だ and な like any other: <?= $jp('きれいな|花[はな]') ?>, <?= $jp('きれいじゃない') ?>.</p>
        </div>

        <div class="kana-sec" id="exceptions">
            <h2 class="sec">Exceptions <span lang="ja">例外</span></h2>
            <ul class="rule-list">
                <li><b>行く</b> go is Group 1, but its て and た forms are <?= $jp('行[い]って') ?>, <?= $jp('行[い]った') ?>, not <span lang="ja" class="jp">いいて</span>.</li>
                <li><b>ある</b> there is: the negative is just <?= $jp('ない') ?>, <?= $jp('なかった') ?>, not <span lang="ja" class="jp">あらない</span>.</li>
                <li><b>来る</b> changes its vowel: <span lang="ja" class="jp">く</span>る in the dictionary form, <span lang="ja" class="jp">こ</span>ない and <span lang="ja" class="jp">こ</span>よう, <span lang="ja" class="jp">き</span>ます and <span lang="ja" class="jp">き</span>て. The kanji stays the same, so watch the furigana.</li>
                <li><b>Honorific verbs</b> <?= $jp('くださる') ?>, <?= $jp('なさる') ?>, <?= $jp('いらっしゃる') ?>, <?= $jp('おっしゃる') ?> and <?= $jp('ござる') ?> are Group 1, but their ます form uses い, not り: <?= $jp('ください') ?>ます, <?= $jp('いらっしゃいます') ?>, <?= $jp('ございます') ?>.</li>
                <li><b>問う</b> ask and <b>請う</b> request make their て form as <?= $jp('問[と]うて') ?>; you will mostly see them in writing.</li>
                <li><b>いい</b> good conjugates from <?= $jp('よい') ?>: <?= $jp('よくない') ?>, <?= $jp('よかった') ?>, <?= $jp('よければ') ?>. So do words built on it, such as <?= $jp('かっこいい') ?> → <?= $jp('かっこよかった') ?>.</li>
            </ul>
        </div>

        <div class="kana-sec" id="casual">
            <h2 class="sec">Casual speech <span lang="ja">縮約形</span> <small>· contractions</small></h2>
            <p class="kana-note mt-0 mb-3">In conversation, some forms are squeezed together. You will hear these all the time, but use the full forms in writing.</p>
            <div class="kana-scroll">
                <table class="te-table casual-table">
                    <caption class="visually-hidden">Casual contractions</caption>
                    <thead><tr><th scope="col">Full</th><th scope="col"><span class="visually-hidden">becomes</span></th><th scope="col">Casual</th><th scope="col">Meaning</th></tr></thead>
                    <tbody>
                        <?php foreach ($casual as [$full, $short, $en]): ?>
                            <tr>
                                <td><?= $word($full, '', 'te-from') ?></td>
                                <td class="te-arrow" aria-hidden="true">→</td>
                                <td><?= $word($short) ?></td>
                                <td class="conj-mean"><?= esc($en) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <p class="kana-note">Dropping the ら from the potential (<?= $jp('食[た]べれる') ?>, <?= $jp('見[み]れる') ?>) is common in speech but is still counted as an error in tests and formal writing.</p>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/chart.js') ?>?v=1"></script>
<?= $this->endSection() ?>
