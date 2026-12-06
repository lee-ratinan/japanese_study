<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= $id ? 'Edit grammar' : 'Add grammar' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$v = fn (string $k) => old($k) ?? ($g[$k] ?? '');
$examples = old('examples') ?? $examples;
?>
<h1 class="page-title h3 mb-3"><?= $id ? 'Edit grammar point' : 'Add a grammar point' ?></h1>
<form method="post" action="<?= base_url($id ? 'grammar/' . $id : 'grammar') ?>">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4"><div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Language</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($languages as $code => $l): ?>
                            <input type="radio" class="btn-check" name="language_code" id="lang-<?= esc($code) ?>" value="<?= esc($code) ?>" <?= $v('language_code') === $code ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="lang-<?= esc($code) ?>"><?= esc($l['name_en']) ?></label>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="pattern">Pattern</label>
                        <input class="form-control form-control-lg cjk" id="pattern" name="pattern" value="<?= esc($v('pattern')) ?>" placeholder="～てもいいです" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="level">Level <span class="text-body-secondary fw-normal">(optional)</span></label>
                        <input class="form-control form-control-lg" id="level" name="level" value="<?= esc($v('level')) ?>" placeholder="N5">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="meaning_en">Meaning in one line</label>
                        <input class="form-control" id="meaning_en" name="meaning_en" value="<?= esc($v('meaning_en')) ?>" placeholder="It's OK to …; may …" required>
                        <div class="form-text">Used as the answer in the grammar quiz, so keep it short.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="connection">How it connects</label>
                        <input class="form-control cjk" id="connection" name="connection" value="<?= esc($v('connection')) ?>" placeholder="V-te form + もいいです">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="explanation">Explanation</label>
                        <textarea class="form-control" id="explanation" name="explanation" rows="8" placeholder="When to use it, nuance, how it differs from similar patterns…"><?= esc($v('explanation')) ?></textarea>
                    </div>
                </div>
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-4"><div class="card-header">Examples</div><div class="card-body" id="examples">
                <?php foreach (array_values($examples) as $i => $ex): ?>
                    <div class="example-row mb-3 pb-3 border-bottom">
                        <input class="form-control cjk mb-1" name="examples[<?= $i ?>][sentence]" value="<?= esc($ex['sentence'] ?? '') ?>" placeholder="Sentence">
                        <input class="form-control form-control-sm cjk mb-1" name="examples[<?= $i ?>][reading]" value="<?= esc($ex['reading'] ?? '') ?>" placeholder="Reading (optional)">
                        <input class="form-control form-control-sm" name="examples[<?= $i ?>][translation_en]" value="<?= esc($ex['translation_en'] ?? '') ?>" placeholder="English translation">
                    </div>
                <?php endforeach ?>
                <button type="button" class="btn btn-sm btn-link px-0" id="add-example"><i class="bi bi-plus-lg"></i> Another example</button>
            </div></div>
            <div class="d-grid"><button class="btn btn-primary btn-lg">Save</button></div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('add-example').addEventListener('click', e => {
    const rows = document.querySelectorAll('.example-row');
    const row = rows[rows.length - 1].cloneNode(true);
    const n = rows.length;
    row.querySelectorAll('input').forEach(i => { i.value = ''; i.name = i.name.replace(/\[\d+\]/, '[' + n + ']'); });
    e.target.closest('button').before(row);
});
</script>
<?= $this->endSection() ?>
