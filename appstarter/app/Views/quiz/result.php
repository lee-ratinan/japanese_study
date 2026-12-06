<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Quiz results<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$right = count(array_filter($results, fn ($r) => $r['correct']));
$total = count($questions);
?>
<div class="quiz-card">
    <div class="card mb-4"><div class="card-body text-center py-5">
        <div class="text-body-secondary"><?= esc($mode) ?></div>
        <div class="quiz-prompt"><?= $right ?> / <?= $total ?></div>
        <div class="fs-5"><?= $total ? round($right / $total * 100) : 0 ?>% correct</div>
    </div></div>
    <div class="list-group mb-4">
        <?php foreach ($questions as $i => $q): $r = $results[$i] ?? null; ?>
            <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="<?= base_url(($q['item_type'] === 'grammar' ? 'grammar/' : 'words/') . $q['item_id']) ?>">
                <i class="bi <?= $r && $r['correct'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' ?>"></i>
                <span class="word-cell"><?= esc($q['prompt']) ?></span>
                <span class="ms-auto text-end small cjk"><?= esc($q['answer']) ?></span>
            </a>
        <?php endforeach ?>
    </div>
    <form method="post" action="<?= base_url('quiz/start') ?>" class="d-flex gap-2">
        <?= csrf_field() ?>
        <?php foreach (session('quiz_settings') ?? [] as $k => $val): ?><input type="hidden" name="<?= esc($k) ?>" value="<?= esc((string) $val) ?>"><?php endforeach ?>
        <button class="btn btn-primary btn-lg flex-grow-1"><i class="bi bi-arrow-repeat"></i> Again</button>
        <a href="<?= base_url('quiz') ?>" class="btn btn-outline-secondary btn-lg">Change settings</a>
    </form>
</div>
<?= $this->endSection() ?>
