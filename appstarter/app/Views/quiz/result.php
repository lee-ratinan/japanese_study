<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Quiz results<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$right = count(array_filter($results, fn ($r) => $r['correct']));
$total = count($questions);
$pct = $total ? round($right / $total * 100) : 0;
$totalMs = array_sum(array_map(fn ($r) => $r['ms'] ?? 0, $results));
$answered = count($results);
$clock = static function (int $ms): string {
    $s = intdiv($ms, 1000);
    return $s >= 60 ? intdiv($s, 60) . ' min ' . ($s % 60) . ' s' : number_format($ms / 1000, 1) . ' s';
};
?>
<div class="quiz-card">
    <div class="q-card mb-4">
        <div class="q-ask"><?= esc($mode) ?></div>
        <div class="score"><?= $right ?> of <?= $total ?></div>
        <div class="quiz-time"><i class="bi bi-stopwatch" aria-hidden="true"></i> <?= $clock($totalMs) ?><?php if ($answered): ?> <span class="text-quiet">· <?= $clock(intdiv($totalMs, $answered)) ?> a question on average</span><?php endif ?></div>
        <div class="fs-5 mt-2"><?= $pct ?>% right. <?= $pct === 100 ? 'Every word moves up a level.' : 'Words you missed come back in your next review.' ?></div>
    </div>
    <h2 class="sec">Your answers</h2>
    <div class="list mb-4">
        <?php foreach ($questions as $i => $q): $r = $results[$i] ?? null; $ok = $r && $r['correct']; ?>
            <div class="item" style="grid-template-columns: auto 1fr auto auto">
                <i class="bi <?= $ok ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>" style="color: var(<?= $ok ? '--ok' : '--miss' ?>); font-size: 1.2rem" aria-label="<?= $ok ? 'Right' : 'Wrong' ?>"></i>
                <a class="w" href="<?= base_url(($q['item_type'] === 'grammar' ? 'grammar/' : 'words/') . $q['item_id']) ?>"><span class="word-cell"><?= esc($q['prompt']) ?></span></a>
                <span class="text-end cjk text-quiet"><?= esc($q['answer']) ?></span>
                <span class="text-end text-quiet q-time"><?= $r ? $clock((int) ($r['ms'] ?? 0)) : '–' ?></span>
            </div>
        <?php endforeach ?>
    </div>
    <form method="post" action="<?= base_url('quiz/start') ?>" class="d-flex gap-2 flex-wrap">
        <?= csrf_field() ?>
        <?php foreach (session('quiz_settings') ?? [] as $k => $val): ?><input type="hidden" name="<?= esc($k) ?>" value="<?= esc((string) $val) ?>"><?php endforeach ?>
        <button class="btn btn-primary btn-lg flex-grow-1"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Play again</button>
        <a href="<?= base_url('quiz') ?>" class="btn btn-outline-secondary btn-lg">Change settings</a>
        <a href="<?= base_url('/') ?>" class="btn btn-link btn-lg">Back to Home</a>
    </form>
</div>
<?= $this->endSection() ?>
