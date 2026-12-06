<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Home<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$totalDue = array_sum(array_column($stats['by_language'], 'due')) + $stats['grammar']['due'];
$totalWords = array_sum(array_column($stats['by_language'], 'total'));
$acc = $stats['week']['answered'] ? round($stats['week']['correct'] / $stats['week']['answered'] * 100) : null;
?>
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <h1 class="page-title h3">おかえり, <?= esc(session('display_name')) ?></h1>
        <p class="text-body-secondary mb-0">
            <?= $totalDue ? "You have <strong>{$totalDue}</strong> item" . ($totalDue > 1 ? 's' : '') . ' due for review.' : 'Nothing is due right now. Add what you learned today.' ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('words/new') ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Add a word</a>
        <a href="<?= base_url('quiz') ?>" class="btn btn-primary"><i class="bi bi-lightning-charge"></i> Start a quiz</a>
    </div>
</div>

<form action="<?= base_url('search') ?>" method="get" class="mb-4">
    <div class="input-group input-group-lg">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input name="q" class="form-control cjk" placeholder="Seen a word before? Type it here — 食べて, たべる, taberu or “eat”" autofocus>
        <button class="btn btn-primary px-4">Look up</button>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="stat"><?= $totalWords ?></div><div class="stat-label">words learned</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="stat <?= $totalDue ? 'text-due' : '' ?>"><?= $totalDue ?></div><div class="stat-label">due for review</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="stat"><?= $stats['grammar']['total'] ?></div><div class="stat-label">grammar points</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
        <div class="stat"><?= $acc === null ? '–' : $acc . '%' ?></div><div class="stat-label">quiz accuracy, last 7 days<?= $stats['week']['answered'] ? ' (' . $stats['week']['answered'] . ' answers)' : '' ?></div>
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">By language</div>
            <div class="card-body">
                <?php if (! $stats['by_language']): ?>
                    <p class="text-body-secondary mb-0">No words yet. <a href="<?= base_url('words/new') ?>">Add your first one</a>.</p>
                <?php endif ?>
                <?php foreach ($languages as $code => $l): if (empty($stats['by_language'][$code])) continue; $s = $stats['by_language'][$code]; ?>
                    <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                        <?= lang_badge($code) ?>
                        <div class="flex-grow-1">
                            <div class="fw-semibold"><?= esc($l['name_en']) ?> <span class="text-body-secondary fw-normal cjk"><?= esc($l['native_name']) ?></span></div>
                            <div class="progress mt-1" title="<?= (int) $s['strong'] ?> well known (box 4+)">
                                <div class="progress-bar" style="width: <?= $s['total'] ? round($s['strong'] / $s['total'] * 100) : 0 ?>%"></div>
                            </div>
                        </div>
                        <div class="text-end small" style="min-width:7rem">
                            <a href="<?= base_url('words?lang=' . rawurlencode($code)) ?>"><?= (int) $s['total'] ?> words</a><br>
                            <?php if ($s['due']): ?><a class="text-due" href="<?= base_url('words?due=1&lang=' . rawurlencode($code)) ?>"><?= (int) $s['due'] ?> due</a><?php else: ?><span class="text-body-secondary">none due</span><?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
                <?php if ($stats['by_language']): ?><p class="small text-body-secondary mt-2 mb-0">The bar shows words you know well (answered right enough times to reach box 4 of 5).</p><?php endif ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">Recently learned <a class="small fw-normal" href="<?= base_url('words') ?>">All</a></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($recent as $w): ?>
                    <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= base_url('words/' . $w['id']) ?>">
                        <?= lang_badge($w['language_code']) ?>
                        <span class="word-cell"><?= esc($w['word']) ?></span>
                        <?php if ($w['reading'] && $w['reading'] !== $w['word']): ?><span class="reading-cell"><?= esc($w['reading']) ?></span><?php endif ?>
                        <span class="ms-auto small text-body-secondary"><?= date('j M', strtotime($w['learned_at'])) ?></span>
                    </a>
                <?php endforeach ?>
                <?php if (! $recent): ?><li class="list-group-item text-body-secondary">Nothing yet.</li><?php endif ?>
            </ul>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
