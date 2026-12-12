<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Quiz <?= $number ?>/<?= $total ?><?= $this->endSection() ?>
<?= $this->section('bodyClass') ?>in-quiz<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$answered = $result !== null;
$isText = mb_strlen($q['prompt']) > 12 && preg_match('/[a-z]/i', $q['prompt']);
$link = base_url(($q['item_type'] === 'grammar' ? 'grammar/' : 'words/') . $q['item_id']);
$done = $number - ($answered ? 0 : 1);
?>
<div class="quiz-card">
    <div class="quiz-top">
        <a class="x" href="<?= base_url('quiz') ?>" aria-label="Stop the quiz"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
        <div class="track" role="progressbar" aria-label="Progress" aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $done ?>"><i style="width: <?= round($done / $total * 100) ?>%"></i></div>
        <span class="n"><?= $number ?> of <?= $total ?></span>
    </div>
    <h1 class="visually-hidden"><?= esc($mode) ?> quiz</h1>

    <div class="q-card">
        <div class="q-ask"><?= esc($q['ask']) ?></div>
        <div class="quiz-prompt <?= $isText ? 'text-prompt' : '' ?>"><?= esc($q['prompt']) ?></div>
        <?php if ($q['prompt_sub']): ?><div class="q-sub"><?= esc($q['prompt_sub']) ?></div><?php endif ?>
    </div>

    <?php if ($q['kind'] === 'choice'): ?>
        <form method="post" action="<?= base_url('quiz/answer') ?>" id="answer-form" class="opts">
            <?= csrf_field() ?>
            <?php foreach ($q['options'] as $i => $opt):
                $cls = '';
                if ($answered) {
                    if ($i === $q['correct']) $cls = 'correct';
                    elseif ((string) $i === $result['given']) $cls = 'wrong';
                } ?>
                <button class="quiz-option cjk <?= $cls ?>" name="answer" value="<?= $i ?>" <?= $answered ? 'disabled' : '' ?>>
                    <span class="key"><?= $i + 1 ?></span><span><?= esc($opt) ?></span>
                </button>
            <?php endforeach ?>
        </form>
    <?php else: ?>
        <form method="post" action="<?= base_url('quiz/answer') ?>" id="answer-form">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="answer">Your answer</label>
            <input class="form-control form-control-lg quiz-typed mb-3 <?= $answered ? ($result['correct'] ? 'is-valid' : 'is-invalid') : '' ?>" id="answer"
                   name="answer" value="<?= esc($result['given'] ?? '') ?>" <?= $answered ? 'disabled' : 'autofocus' ?> autocomplete="off" autocapitalize="off" spellcheck="false" lang="ja">
            <?php if (! $answered): ?>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-lg flex-grow-1">Check</button>
                    <button class="btn btn-outline-secondary btn-lg" name="answer" value="" formnovalidate>I don’t know</button>
                </div>
            <?php endif ?>
        </form>
    <?php endif ?>

    <?php if ($answered): ?>
        <div class="verdict <?= $result['correct'] ? 'good' : 'bad' ?>" role="status">
            <p>
                <b><?= $result['correct'] ? 'Correct' : 'Not quite' ?></b>
                The answer is <span class="cjk"><?= esc($q['answer']) ?></span>. <a href="<?= $link ?>" target="_blank">Open this <?= $q['item_type'] === 'grammar' ? 'grammar point' : 'word' ?></a>
            </p>
            <form method="post" action="<?= base_url('quiz/next') ?>" id="next-form">
                <?= csrf_field() ?>
                <button class="btn btn-primary" autofocus><?= $number < $total ? 'Next question' : 'See results' ?></button>
            </form>
        </div>
        <p class="hint">Press <kbd>Enter</kbd> to continue</p>
    <?php elseif ($q['kind'] === 'choice'): ?>
        <p class="hint">Press <kbd>1</kbd> to <kbd><?= count($q['options']) ?></kbd> to answer</p>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('keydown', e => {
    if (e.target.tagName === 'INPUT') return;
    const next = document.getElementById('next-form');
    if (next && e.key === 'Enter' && e.target.tagName !== 'BUTTON') { e.preventDefault(); next.submit(); return; }
    if (!/^[1-9]$/.test(e.key)) return;
    const btn = document.querySelectorAll('.quiz-option:not(:disabled)')[+e.key - 1];
    if (btn) btn.click();
});
</script>
<?= $this->endSection() ?>
