<?= $this->extend('layout') ?>
<?= $this->section('title') ?>My words<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $isNew = $filters['show'] === 'new'; ?>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h1 class="page-title h3">My words</h1>
        <p class="text-body-secondary mb-0"><?= $total ?> word<?= $total === 1 ? '' : 's' ?><?= $isNew ? ' you have not learned yet' : '' ?></p>
    </div>
    <a href="<?= base_url('words/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add word</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-12">
        <div class="btn-group" role="group" aria-label="Which words">
            <input type="radio" class="btn-check" name="show" value="" id="show-mine" <?= $isNew ? '' : 'checked' ?> onchange="this.form.submit()">
            <label class="btn btn-outline-primary" for="show-mine"><i class="bi bi-journal-check"></i> Learned</label>
            <input type="radio" class="btn-check" name="show" value="new" id="show-new" <?= $isNew ? 'checked' : '' ?> onchange="this.form.submit()">
            <label class="btn btn-outline-primary" for="show-new"><i class="bi bi-stars"></i> Not learned yet</label>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <select name="lang" class="form-select" onchange="this.form.submit()">
            <option value="">All languages</option>
            <?php foreach ($languages as $code => $l): ?><option value="<?= esc($code) ?>" <?= $filters['lang'] === $code ? 'selected' : '' ?>><?= esc($l['name_en']) ?></option><?php endforeach ?>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <select name="pos" class="form-select" onchange="this.form.submit()">
            <option value="">Any part of speech</option>
            <?php foreach ($pos as $p): ?><option value="<?= $p['id'] ?>" <?= (string) $filters['pos'] === (string) $p['id'] ? 'selected' : '' ?>><?= $p['parent_id'] ? '&nbsp;&nbsp;&nbsp;' : '' ?><?= esc($p['name_en']) ?></option><?php endforeach ?>
        </select>
    </div>
    <div class="col-6 col-md-2">
        <input name="level" class="form-control" placeholder="Level" value="<?= esc($filters['level'] ?? '') ?>" onchange="this.form.submit()">
    </div>
    <div class="col-6 col-md-2">
        <select name="sort" class="form-select" onchange="this.form.submit()">
            <?php foreach ($isNew ? ['' => 'Newest first', 'word' => 'A → Z'] : ['' => 'Newest first', 'word' => 'A → Z', 'due' => 'Due soonest', 'weak' => 'Weakest first'] as $k => $label): ?>
                <option value="<?= $k ?>" <?= ($filters['sort'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <?php if (! $isNew): ?>
    <div class="col-md-2 d-flex align-items-center">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="due" value="1" id="due" <?= $filters['due'] ? 'checked' : '' ?> onchange="this.form.submit()">
            <label class="form-check-label" for="due">Due only</label>
        </div>
    </div>
    <?php endif ?>
</form>

<?php if (! $rows && $isNew): ?>
    <div class="card"><div class="card-body text-body-secondary">You have learned every word that matches. <a href="<?= base_url('words/new') ?>">Add a new one</a>.</div></div>
<?php elseif (! $rows): ?>
    <div class="card"><div class="card-body text-body-secondary">No words here yet. <a href="<?= base_url('words/new') ?>">Add one</a>.</div></div>
<?php else: ?>
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr class="small text-body-secondary"><th></th><th>Word</th><th>Meaning</th><th class="d-none d-md-table-cell">Type</th><?php if ($isNew): ?><th></th><?php else: ?><th>Strength</th><th class="d-none d-md-table-cell">Review</th><?php endif ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr class="row-link" onclick="location.href='<?= base_url('words/' . $r['id']) ?>'">
                <td style="width:2.5rem"><?= lang_badge($r['language_code']) ?></td>
                <td>
                    <a href="<?= base_url('words/' . $r['id']) ?>" class="word-cell text-decoration-none text-reset"><?= esc($r['word']) ?></a>
                    <div class="reading-cell"><?= esc(implode(' · ', array_filter([$r['reading'] !== $r['word'] ? $r['reading'] : null, $r['romanization']]))) ?></div>
                </td>
                <td><?= esc($meanings[$r['id']] ?? '') ?></td>
                <td class="d-none d-md-table-cell"><?php if ($r['pos_id']): ?><span class="pos-chip"><?= esc(pos_label((int) $r['pos_id'])) ?></span><?php endif ?></td>
                <?php if ($isNew): ?>
                <td class="text-end" onclick="event.stopPropagation()">
                    <form method="post" action="<?= base_url('words/' . $r['id'] . '/learn') ?>"><?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-plus-lg"></i> Learn</button>
                    </form>
                </td>
                <?php else: ?>
                <td><?= box_badge($r['box']) ?></td>
                <td class="d-none d-md-table-cell small"><?= due_label($r['due_at']) ?></td>
                <?php endif ?>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
</div>
<?php if ($pages > 1): $qs = fn ($p) => '?' . http_build_query(array_filter($filters) + ['page' => $p]); ?>
    <nav class="mt-3"><ul class="pagination justify-content-center">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $qs($page - 1) ?>">Previous</a></li>
        <li class="page-item disabled"><span class="page-link"><?= $page ?> / <?= $pages ?></span></li>
        <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $qs($page + 1) ?>">Next</a></li>
    </ul></nav>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
