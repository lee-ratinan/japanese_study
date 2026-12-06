<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Grammar<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h1 class="page-title h3">Grammar</h1>
        <p class="text-body-secondary mb-0"><?= $mine ? 'Grammar points in your list.' : 'Every grammar point in the shared library.' ?></p>
    </div>
    <a href="<?= base_url('grammar/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add grammar</a>
</div>
<form method="get" class="row g-2 mb-3">
    <div class="col-md-5"><input name="q" class="form-control cjk" placeholder="Search pattern, meaning, explanation or example" value="<?= esc($q ?? '') ?>"></div>
    <div class="col-md-3">
        <select name="lang" class="form-select" onchange="this.form.submit()">
            <option value="">All languages</option>
            <?php foreach ($languages as $code => $l): ?><option value="<?= esc($code) ?>" <?= $lang === $code ? 'selected' : '' ?>><?= esc($l['name_en']) ?></option><?php endforeach ?>
        </select>
    </div>
    <div class="col-md-4 d-flex align-items-center gap-3">
        <div class="btn-group">
            <a class="btn btn-sm btn-outline-primary <?= $mine ? 'active' : '' ?>" href="?<?= http_build_query(array_filter(['lang' => $lang, 'q' => $q])) ?>">Mine</a>
            <a class="btn btn-sm btn-outline-primary <?= $mine ? '' : 'active' ?>" href="?<?= http_build_query(array_filter(['lang' => $lang, 'q' => $q, 'all' => 1])) ?>">All</a>
        </div>
        <?php if (! $mine): ?><input type="hidden" name="all" value="1"><?php endif ?>
    </div>
</form>
<?php if (! $rows): ?>
    <div class="card"><div class="card-body text-body-secondary">No grammar points yet.</div></div>
<?php else: ?>
<div class="list-group">
    <?php foreach ($rows as $g): ?>
        <a class="list-group-item list-group-item-action py-3" href="<?= base_url('grammar/' . $g['id']) ?>">
            <div class="d-flex align-items-center gap-3">
                <?= lang_badge($g['language_code']) ?>
                <div class="flex-grow-1">
                    <span class="word-cell"><?= esc($g['pattern']) ?></span>
                    <?php if ($g['level']): ?><span class="pos-chip ms-2"><?= esc($g['level']) ?></span><?php endif ?>
                    <div><?= esc($g['meaning_en']) ?></div>
                    <?php if ($g['connection']): ?><div class="small text-body-secondary cjk"><?= esc($g['connection']) ?></div><?php endif ?>
                </div>
                <?php if ($g['in_list']): ?><div class="text-end small"><?= box_badge($g['box']) ?><br><?= due_label($g['due_at']) ?></div><?php endif ?>
            </div>
        </a>
    <?php endforeach ?>
</div>
<?php endif ?>
<?= $this->endSection() ?>
