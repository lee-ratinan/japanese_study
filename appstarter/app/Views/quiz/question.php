<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Quiz <?= $number ?>/<?= $total ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$answered = $result !== null;
$isText = mb_strlen($q['prompt']) > 12 && preg_match('/[a-z]/i', $q['prompt']);
$link = base_url(($q['item_type'] === 'grammar' ? 'grammar/' : 'words/') . $q['item_id']);
?>
<div class="quiz-card">
    <div class="d-flex justify-content-between small text-body-secondary mb-2">
        <span><?= esc($mode) ?></span>
        <span><?= $number ?> / <?= $total ?> · <?= $score ?> right</span>
    </div>
    <div class="progress mb-4"><div class="progress-bar" style="width: <?= round(($number - ($answered ? 0 : 1)) / $total * 100) ?>%"></div></div>

    <div class="card mb-3"><div class="card-body text-center py-5">
        <div class="text-body-secondary small mb-3"><?= esc($q['ask']) ?></div>
        <div class="quiz-prompt <?= $isText ? 'text-prompt' : '' ?>"><?= esc($q['prompt']) ?></div>
        <?php if ($q['prompt_sub']): ?><div class="text-body-secondary mt-2 cjk"><?= esc($q['prompt_sub']) ?></div><?php endif ?>
    </div></div>

    <?php if ($q['kind'] === 'choice'): ?>
        <form method="post" action="<?= base_url('quiz/answer') ?>" id="answer-form">
            <?= csrf_field() ?>
            <?php foreach ($q['options'] as $i => $opt):
                $cls = '';
                if ($answered) {
                    if ($i === $q['correct']) $cls = 'correct';
                    elseif ((string) $i === $result['given']) $cls = 'wrong';
                } ?>
                <button class="quiz-option cjk <?= $cls ?>" name="answer" value="<?= $i ?>" <?= $answered ? 'disabled' : '' ?>>
                    <span class="key"><?= $i + 1 ?></span><?= esc($opt) ?>
                </button>
            <?php endforeach ?>
        </form>
    <?php else: ?>
        <form method="post" action="<?= base_url('quiz/answer') ?>" id="answer-form">
            <?= csrf_field() ?>
            <input class="form-control form-control-lg quiz-typed mb-3 <?= $answered ? ($result['correct'] ? 'is-valid' : 'is-invalid') : '' ?>"
                   name="answer" value="<?= esc($result['given'] ?? '') ?>" <?= $answered ? 'disabled' : 'autofocus' ?> autocomplete="off" autocapitalize="off" spellcheck="false" lang="ja">
            <?php if (! $answered): ?>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-lg flex-grow-1">Check</button>
                    <button class="btn btn-outline-secondary btn-lg" name="answer" value="" formnovalidate>I don't know</button>
                </div>
            <?php endif ?>
        </form>
    <?php endif ?>

    <?php if ($answered): ?>
        <div class="alert <?= $result['correct'] ? 'alert-success' : 'alert-danger' ?> mt-3 d-flex justify-content-between align-items-center">
            <div>
                <strong><?= $result['correct'] ? '正解! Correct.' : 'Not quite.' ?></strong>
                <span class="ms-1">Answer: <span class="cjk"><?= esc($q['answer']) ?></span></span>
            </div>
            <a href="<?= $link ?>" target="_blank" class="small">Details <i class="bi bi-box-arrow-up-right"></i></a>
        </div>
        <form method="post" action="<?= base_url('quiz/next') ?>" id="next-form">
            <?= csrf_field() ?>
            <button class="btn btn-primary btn-lg w-100" autofocus><?= $number < $total ? 'Next' : 'See results' ?> <i class="bi bi-arrow-right"></i></button>
        </form>
        <p class="text-center small text-body-secondary mt-2">Press Enter to continue</p>
    <?php elseif ($q['kind'] === 'choice'): ?>
        <p class="text-center small text-body-secondary mt-2">Press 1–<?= count($q['options']) ?> to answer</p>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('keydown', e => {
    if (e.target.tagName === 'INPUT') return;
    const next = document.getElementById('next-form');
    if (next && e.key === 'Enter') { e.preventDefault(); next.submit(); return; }
    const btn = document.querySelector('.quiz-option:not(:disabled):nth-of-type(' + e.key + ')');
    if (/^[1-9]$/.test(e.key) && btn) btn.click();
});
</script>
<?= $this->endSection() ?>
