<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Search<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form method="get" class="row g-2 mb-4">
    <div class="col-md-7"><input name="q" class="form-control form-control-lg cjk" value="<?= esc($q) ?>" placeholder="Word, reading, romanization, any form, or English meaning" autofocus></div>
    <div class="col-md-3">
        <select name="lang" class="form-select form-select-lg">
            <option value="">All languages</option>
            <?php foreach ($languages as $code => $l): ?><option value="<?= esc($code) ?>" <?= $lang === $code ? 'selected' : '' ?>><?= esc($l['name_en']) ?></option><?php endforeach ?>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary btn-lg">Search</button></div>
</form>

<?php if ($q === ''): ?>
    <p class="text-body-secondary">Search the shared dictionary. Conjugated forms work too: <span class="cjk">食べて</span> finds <span class="cjk">食べる</span>.</p>
<?php else: ?>
    <h2 class="h5 mb-3">Words <span class="text-body-secondary fw-normal">(<?= count($words) ?>)</span></h2>
    <?php if (! $words): ?>
        <div class="card mb-4"><div class="card-body">
            Nothing found for “<span class="cjk"><?= esc($q) ?></span>”.
            <a class="btn btn-sm btn-primary ms-2" href="<?= base_url('words/new?word=' . rawurlencode($q) . ($lang ? '&lang=' . rawurlencode($lang) : '')) ?>"><i class="bi bi-plus-lg"></i> Add it as a new word</a>
        </div></div>
    <?php else: ?>
        <div class="list-group mb-4">
        <?php foreach ($words as $w): ?>
            <div class="list-group-item d-flex flex-wrap align-items-center gap-3 py-3">
                <?= lang_badge($w['language_code']) ?>
                <div class="flex-grow-1" style="min-width: 220px">
                    <a href="<?= base_url('words/' . $w['id']) ?>" class="word-cell text-decoration-none"><?= esc($w['word']) ?></a>
                    <?php if ($w['reading'] && $w['reading'] !== $w['word']): ?><span class="reading-cell ms-1"><?= esc($w['reading']) ?></span><?php endif ?>
                    <?php if ($w['romanization']): ?><span class="reading-cell ms-1"><?= esc($w['romanization']) ?></span><?php endif ?>
                    <?php if ($w['pos_id']): ?><span class="pos-chip ms-2"><?= esc(pos_label((int) $w['pos_id'])) ?></span><?php endif ?>
                    <?php if ($w['matched_form']): ?>
                        <div class="small mt-1"><i class="bi bi-arrow-return-right"></i> <span class="cjk"><?= esc($w['matched_form']) ?></span> is the <?= esc($w['matched_form_type']) ?></div>
                    <?php endif ?>
                    <div class="mt-1"><?= esc($meanings[$w['id']] ?? '') ?></div>
                </div>
                <div class="text-end">
                    <?php if ($w['in_list']): ?>
                        <span class="badge text-bg-light border"><i class="bi bi-check2"></i> You learned this</span>
                        <div class="small mt-1"><?= box_badge($w['box']) ?> <?= due_label($w['due_at']) ?></div>
                    <?php else: ?>
                        <form method="post" action="<?= base_url('words/' . $w['id'] . '/learn') ?>"><?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> Add to my list</button>
                        </form>
                    <?php endif ?>
                </div>
            </div>
        <?php endforeach ?>
        </div>
        <p class="small text-body-secondary">Not the one? <a href="<?= base_url('words/new?word=' . rawurlencode($q)) ?>">Add “<?= esc($q) ?>” as a new word</a>.</p>
    <?php endif ?>

    <?php if ($grammar): ?>
        <h2 class="h5 mb-3 mt-4">Grammar <span class="text-body-secondary fw-normal">(<?= count($grammar) ?>)</span></h2>
        <div class="list-group">
        <?php foreach ($grammar as $g): ?>
            <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="<?= base_url('grammar/' . $g['id']) ?>">
                <?= lang_badge($g['language_code']) ?>
                <span class="word-cell"><?= esc($g['pattern']) ?></span>
                <span><?= esc($g['meaning_en']) ?></span>
                <?php if ($g['in_list']): ?><span class="ms-auto"><?= box_badge($g['box']) ?></span><?php endif ?>
            </a>
        <?php endforeach ?>
        </div>
    <?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
