<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Leaderboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$TOP = \App\Models\LeaderboardModel::TOP;
$rankBox = \App\Models\LeaderboardModel::RANK_BOX;
$L = $languages[$lang];
$top = $board['top'];
$me = $board['me'];
$meOutside = $me && ($me['rank'] === null || $me['rank'] > $TOP);
// one scale for every bar on screen, so the known-well parts line up from the left edge
$max = max([1, ...array_column($top, 'total'), ...($meOutside ? [$me['total']] : [])]);
$plural = fn (int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);

$row = function (array $r, ?string $sub = null) use ($userId, $max, $rankBox) {
    $isMe = (int) $r['user_id'] === $userId;
    $label = $r['display_name'] . ': ' . $r['score'] . ' words at level ' . $rankBox . ' or above, ' . $r['total'] . ' words in all';
    ob_start(); ?>
    <li class="rank-row<?= $r['rank'] === 1 ? ' r1' : '' ?><?= $isMe ? ' me' : '' ?>">
        <span class="pos"><?php if ($r['rank']): ?><span class="visually-hidden"><?= ordinal($r['rank']) ?> place: </span><?= $r['rank'] ?><?php else: ?>–<?php endif ?></span>
        <?= user_avatar($r) ?>
        <span class="who"><b><?= esc($r['display_name']) ?><?php if ($isMe): ?> <span class="you">You</span><?php endif ?></b><?= $sub ?? '<span>@' . esc($r['username']) . '</span>' ?></span>
        <span class="num"><b><?= $r['score'] ?></b><span>known well</span></span>
        <span class="track-row"><?= rank_bar($r['boxes'], $r['total'], $max, $rankBox, $label) ?></span>
    </li>
    <?php return ob_get_clean();
};
?>
<div class="board-wrap">
    <div class="mb-4">
        <h1 class="mb-1">Leaderboard</h1>
        <p class="lede">The <?= $TOP ?> people who know the most words in each language. Words count once they reach level <?= $rankBox ?>.</p>
    </div>

    <nav class="langs mb-4" aria-label="Language">
        <?php foreach ($languages as $code => $l): ?>
            <a href="<?= base_url('ranks?lang=' . rawurlencode($code)) ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>><?= lang_badge($code) ?><?= esc($l['name_en']) ?></a>
        <?php endforeach ?>
    </nav>

    <section class="board strip" style="--c: var(--l-<?= esc($lang, 'attr') ?>)" aria-labelledby="board-h">
        <div class="board-title">
            <?= lang_badge($lang) ?>
            <h2 id="board-h"><?= esc($L['name_en']) ?> <small lang="<?= esc($lang, 'attr') ?>"><?= esc($L['native_name']) ?></small></h2>
            <span class="total"><?= $plural($board['learners'], 'learner', 'learners') ?></span>
        </div>

        <ol class="list-unstyled m-0">
            <?php foreach ($top as $r): ?>
                <?= $row($r) ?>
            <?php endforeach ?>
            <?php for ($i = count($top); $i < $TOP; $i++): ?>
                <li class="rank-row open">
                    <span class="pos"><?= $i + 1 ?></span>
                    <span class="avatar" aria-hidden="true"><i class="bi bi-plus"></i></span>
                    <span class="who"><b>Open spot</b><span>Get a <?= esc($L['name_en']) ?> word to level <?= $rankBox ?></span></span>
                    <span class="num"></span>
                </li>
            <?php endfor ?>
        </ol>

        <?php if ($meOutside): ?>
            <div class="rank-gap" aria-hidden="true">⋯</div>
            <ol class="list-unstyled m-0">
                <?php if ($me['rank'] === null): ?>
                    <?= $row($me, '<span class="climb">Get a word to level ' . $rankBox . ' to join</span>') ?>
                <?php else: ?>
                    <?= $row($me, '<span class="climb">' . $board['climb']['need'] . ' more to reach ' . ordinal($board['climb']['target']) . '</span>') ?>
                <?php endif ?>
            </ol>
        <?php endif ?>

        <div class="board-foot">
            <div class="legend m-0" aria-hidden="true">
                <span class="strength" style="width:40px"><i class="b5" style="flex:1"></i><i class="b4" style="flex:1"></i></span><span>Level <?= $rankBox ?>–5, counts</span>
                <span class="strength rest ms-2" style="width:56px"><i class="b3" style="flex:1"></i><i class="b2" style="flex:1"></i><i class="b1" style="flex:1"></i><i class="b0" style="flex:1"></i></span><span>Still learning</span>
            </div>
            <?php if ($me): ?>
                <form method="post" action="<?= base_url('quiz/start') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="mode" value="meaning">
                    <input type="hidden" name="lang" value="<?= esc($lang, 'attr') ?>">
                    <input type="hidden" name="count" value="10">
                    <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-lightning-charge" aria-hidden="true"></i> Practise <?= esc($L['name_en']) ?></button>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('words/new') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add a <?= esc($L['name_en']) ?> word</a>
            <?php endif ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
