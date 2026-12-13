<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Home<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$wordsDue = array_sum(array_column($stats['by_language'], 'due'));
$grammarDue = $stats['grammar']['due'];
$acc = $stats['week']['answered'] ? round($stats['week']['correct'] / $stats['week']['answered'] * 100) : null;
$plural = fn (int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);

$top = $pile[0] ?? null;
if ($top) {
    $topLang = $top['language_code'];
    $topDueInLang = (int) ($stats['by_language'][$topLang]['due'] ?? 0);
    $isDue = strtotime($top['due_at']) <= time();
    $topPos = $top['pos_id'] ? pos_label((int) $top['pos_id']) : '';
    $roman = $top['romanization'] ?: '';
    $reading = $top['reading'] && $top['reading'] !== $top['word'] ? $top['reading'] : '';
}
$maxDay = max(1, max($days));
?>
<div class="home">
    <div class="greet">
        <h1 class="mb-1"><span lang="ja">おかえり</span>、<?= esc(session('display_name')) ?></h1>
        <p class="lede">
            <?php if ($wordsDue || $grammarDue): ?>
                <?php $parts = array_filter([$wordsDue ? '<strong>' . $plural($wordsDue, 'word', 'words') . '</strong>' : '', $grammarDue ? '<strong>' . $plural($grammarDue, 'grammar point', 'grammar points') . '</strong>' : '']); ?>
                <?= implode(' and ', $parts) ?> <?= ($wordsDue + $grammarDue) === 1 ? 'is' : 'are' ?> ready for review.
            <?php else: ?>
                Nothing is due right now. Add what you learned today.
            <?php endif ?>
        </p>
    </div>

    <div>
        <?php if ($top): ?>
            <div class="pile">
                <?php foreach (array_reverse(array_slice($pile, 1, 2), true) as $i => $p): ?>
                    <div class="under strip u<?= $i + 1 ?>" style="--c: var(--l-<?= esc($p['language_code'], 'attr') ?>)" aria-hidden="true"></div>
                <?php endforeach ?>
                <button type="button" class="flash" id="flash" aria-pressed="false"
                        aria-label="<?= esc($top['word'], 'attr') ?>. Show the meaning">
                    <span class="flip">
                        <span class="face front strip" style="--c: var(--l-<?= esc($topLang, 'attr') ?>)">
                            <span class="face-meta">
                                <?= lang_badge($topLang) ?>
                                <span><?= esc($languages[$topLang]['name_en'] ?? $topLang) ?><?= $topPos ? ', ' . esc(mb_strtolower($topPos)) : '' ?></span>
                                <span class="when<?= $isDue ? ' late' : '' ?>"><?= esc(due_phrase($top['due_at'])) ?></span>
                            </span>
                            <?= hw($top['word'], $topLang, 'hw' . (mb_strlen($top['word']) > 5 ? ' long' : '')) ?>
                            <span class="reading" lang="<?= esc($topLang, 'attr') ?>"><?= esc($reading ?: $roman) ?></span>
                            <span class="face-hint"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Remember it? Tap to check</span>
                        </span>
                        <span class="face back strip" style="--c: var(--l-<?= esc($topLang, 'attr') ?>)" aria-hidden="true">
                            <span class="face-meta"><?= lang_badge($topLang) ?><span><?= esc($reading && $roman ? $roman : ($reading ?: $roman)) ?></span></span>
                            <span class="meaning"><?= esc($topMeanings[0] ?? 'No meaning saved yet') ?></span>
                            <span class="also"><?= count($topMeanings) > 1 ? 'Also: ' . esc(implode(', ', array_slice($topMeanings, 1, 3))) : '' ?></span>
                            <?php if ($kin): ?>
                                <span class="kin">
                                    <?php foreach ($kin as $code => $k): ?>
                                        <span><?= lang_badge($code) ?><?= hw($k['word'], $code) ?></span>
                                    <?php endforeach ?>
                                </span>
                            <?php endif ?>
                        </span>
                    </span>
                </button>
            </div>
            <div class="actions">
                <form method="post" action="<?= base_url('quiz/start') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="mode" value="meaning">
                    <input type="hidden" name="lang" value="<?= esc($topLang) ?>">
                    <input type="hidden" name="count" value="<?= $topDueInLang ? min(50, $topDueInLang) : 10 ?>">
                    <?php if ($topDueInLang): ?><input type="hidden" name="due_only" value="1"><?php endif ?>
                    <button class="btn btn-primary btn-lg">
                        <?= $topDueInLang ? 'Review ' . $topDueInLang . ' due' : 'Practise 10' ?> <?= esc($languages[$topLang]['name_en'] ?? '') ?> <?= ($topDueInLang ?: 10) === 1 ? 'word' : 'words' ?>
                    </button>
                </form>
                <a class="btn btn-outline-secondary btn-lg" href="<?= base_url('quiz') ?>">Choose another quiz</a>
            </div>
        <?php else: ?>
            <div class="empty-pile">
                <span class="hw" lang="ja" aria-hidden="true">勉強</span>
                <h2 class="sec">Your review pile is empty</h2>
                <p class="text-quiet">Add a word you learned today. It joins the pile and comes back for review at the right time.</p>
                <a class="btn btn-primary btn-lg" href="<?= base_url('words/new') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add your first word</a>
            </div>
        <?php endif ?>
    </div>

    <div class="side">
        <section aria-labelledby="h-lang">
            <h2 class="sec" id="h-lang">Your languages</h2>
            <?php if (! $stats['by_language']): ?>
                <p class="text-quiet">Words you add show up here, grouped by language.</p>
            <?php else: ?>
                <div class="lang-rows">
                    <?php foreach ($languages as $code => $l): if (empty($stats['by_language'][$code])) continue; $s = $stats['by_language'][$code]; ?>
                        <div class="lang-row">
                            <?= lang_badge($code) ?>
                            <a class="name" href="<?= base_url('words?lang=' . rawurlencode($code)) ?>"><?= esc($l['name_en']) ?><small lang="<?= esc($code, 'attr') ?>"><?= esc($l['native_name']) ?></small></a>
                            <span class="count">
                                <?= $plural((int) $s['total'], 'word', 'words') ?><?php if ($s['due']): ?>, <a class="text-due" href="<?= base_url('words?due=1&lang=' . rawurlencode($code)) ?>"><?= (int) $s['due'] ?> due</a><?php else: ?>, none due<?php endif ?>
                            </span>
                            <?= strength_bar($stats['boxes_by_language'][$code] ?? [], 'How well you know your ' . $l['name_en'] . ' words') ?>
                        </div>
                    <?php endforeach ?>
                </div>
                <div class="legend" aria-hidden="true"><span>New</span><span class="strength"><i class="b0" style="flex:1"></i><i class="b1" style="flex:1"></i><i class="b2" style="flex:1"></i><i class="b3" style="flex:1"></i><i class="b4" style="flex:1"></i><i class="b5" style="flex:1"></i></span><span>Known well</span></div>
            <?php endif ?>
        </section>

        <section aria-labelledby="h-week">
            <h2 class="sec" id="h-week">This week</h2>
            <div class="week">
                <div>
                    <div class="week-num"><?= $acc === null ? '–' : $acc . '%' ?></div>
                    <div class="week-txt"><?= $acc === null ? 'No quiz answers yet' : 'right, from ' . $plural($stats['week']['answered'], 'answer', 'answers') ?></div>
                </div>
                <div class="bars-wrap">
                    <div class="bars" role="img" aria-label="Answers per day: <?= esc(implode(', ', array_map(fn ($d, $n) => date('D', strtotime($d)) . ' ' . $n, array_keys($days), $days)), 'attr') ?>">
                        <?php $last = array_key_last($days); foreach ($days as $d => $n): ?>
                            <i<?= $d === $last ? ' class="today"' : '' ?> style="height: <?= round($n / $maxDay * 100) ?>%" title="<?= date('D j M', strtotime($d)) ?>: <?= $n ?>"></i>
                        <?php endforeach ?>
                    </div>
                    <div class="days" aria-hidden="true"><?php foreach (array_keys($days) as $d): ?><span><?= date('D', strtotime($d))[0] ?></span><?php endforeach ?></div>
                </div>
            </div>
        </section>

        <?php if ($ranks): ?>
            <section aria-labelledby="h-ranks">
                <div class="d-flex justify-content-between align-items-baseline">
                    <h2 class="sec" id="h-ranks">Your ranks</h2>
                    <a href="<?= base_url('ranks') ?>">Leaderboard</a>
                </div>
                <div class="lang-rows">
                    <?php foreach ($languages as $code => $l): if (empty($ranks[$code])) continue; $r = $ranks[$code]; ?>
                        <div class="lang-row rank-line">
                            <?= lang_badge($code) ?>
                            <a class="name" href="<?= base_url('ranks?lang=' . rawurlencode($code)) ?>"><?= esc($l['name_en']) ?><small lang="<?= esc($code, 'attr') ?>"><?= esc($l['native_name']) ?></small></a>
                            <span class="count"><?php if ($r['rank']): ?><b><?= ordinal($r['rank']) ?></b> of <?= $r['learners'] ?><?php else: ?>Not ranked yet<?php endif ?></span>
                            <span class="sub">
                                <?php if (! $r['rank']): ?>
                                    <span class="up">Get a word to level <?= \App\Models\LeaderboardModel::RANK_BOX ?> to join</span>
                                <?php else: ?>
                                    <?= $plural($r['score'], 'word', 'words') ?> known well<?php if ($r['target']): ?> · <span class="up"><?= $r['need'] ?> more to reach <?= ordinal($r['target']) ?></span><?php else: ?> · top of the board<?php endif ?>
                                <?php endif ?>
                            </span>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>
    </div>

    <?php if ($recent): ?>
        <section class="recent" aria-labelledby="h-recent">
            <div class="d-flex justify-content-between align-items-baseline">
                <h2 class="sec" id="h-recent">Added recently</h2>
                <a href="<?= base_url('words') ?>">All my words</a>
            </div>
            <div class="recent-list">
                <?php foreach ($recent as $w): ?>
                    <a class="chip" href="<?= base_url('words/' . $w['id']) ?>">
                        <?= lang_badge($w['language_code']) ?><?= hw($w['word'], $w['language_code']) ?>
                        <?php if (! empty($recentMeans[$w['id']])): ?><span class="m"><?= esc(explode('; ', $recentMeans[$w['id']])[0]) ?></span><?php endif ?>
                    </a>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const flash = document.getElementById('flash');
if (flash) {
    const label = flash.getAttribute('aria-label');
    flash.addEventListener('click', () => {
        const on = flash.classList.toggle('flipped');
        flash.setAttribute('aria-pressed', on);
        flash.querySelector('.front').setAttribute('aria-hidden', on);
        flash.querySelector('.back').setAttribute('aria-hidden', !on);
        flash.setAttribute('aria-label', on ? flash.querySelector('.back .meaning').textContent + '. Show the word again' : label);
    });
}
</script>
<?= $this->endSection() ?>
