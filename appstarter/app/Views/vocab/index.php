<?= $this->extend('layout') ?>
<?= $this->section('title') ?>My words<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$isNew = $filters['show'] === 'new';
// link to this page with some filters changed; page resets unless given
$url = fn (array $change) => base_url('words') . (($q = http_build_query(array_filter(array_merge($filters, ['page' => null], $change), fn ($v) => $v !== null && $v !== ''))) ? '?' . $q : '');
$on = fn (bool $b) => $b ? ' aria-current="true"' : '';
?>
<div class="head-row">
    <div>
        <h1 class="page-title">My words</h1>
        <p class="lede"><?= $total ?> word<?= $total === 1 ? '' : 's' ?><?= $isNew ? ' in the dictionary you haven’t learned yet' : ($filters['due'] ? ' due for review' : ' you’ve learned') ?></p>
    </div>
</div>

<div class="filters">
    <nav class="seg" aria-label="Which words">
        <a href="<?= $url(['show' => null, 'sort' => null]) ?>"<?= $on(! $isNew) ?>>Learned</a>
        <a href="<?= $url(['show' => 'new', 'due' => null, 'sort' => null]) ?>"<?= $on($isNew) ?>>Not learned yet</a>
    </nav>
    <nav class="langs" aria-label="Language">
        <a class="all" href="<?= $url(['lang' => null]) ?>"<?= $on(empty($filters['lang'])) ?>>All</a>
        <?php foreach ($languages as $code => $l): ?>
            <a href="<?= $url(['lang' => $code]) ?>"<?= $on($filters['lang'] === $code) ?>><?= lang_badge($code) ?><?= esc($l['name_en']) ?></a>
        <?php endforeach ?>
    </nav>
    <form method="get" class="more-filters">
        <?php foreach (['show', 'lang'] as $k): if (! empty($filters[$k])): ?><input type="hidden" name="<?= $k ?>" value="<?= esc($filters[$k]) ?>"><?php endif; endforeach ?>
        <?php if (! $isNew): ?>
            <div class="form-check mb-0 me-1">
                <input class="form-check-input" type="checkbox" name="due" value="1" id="due" <?= $filters['due'] ? 'checked' : '' ?> onchange="this.form.submit()">
                <label class="form-check-label" for="due">Due only</label>
            </div>
        <?php endif ?>
        <label class="visually-hidden" for="pos">Part of speech</label>
        <select name="pos" id="pos" class="form-select" onchange="this.form.submit()">
            <option value="">Any type</option>
            <?php foreach ($pos as $p): ?><option value="<?= $p['id'] ?>" <?= (string) $filters['pos'] === (string) $p['id'] ? 'selected' : '' ?>><?= $p['parent_id'] ? '&nbsp;&nbsp;&nbsp;' : '' ?><?= esc($p['name_en']) ?></option><?php endforeach ?>
        </select>
        <label class="visually-hidden" for="level">Level</label>
        <input name="level" id="level" class="form-control" placeholder="Level" value="<?= esc($filters['level'] ?? '') ?>" onchange="this.form.submit()">
        <label class="visually-hidden" for="sort">Sort</label>
        <select name="sort" id="sort" class="form-select" onchange="this.form.submit()">
            <?php foreach ($isNew ? ['' => 'Newest first', 'word' => 'A to Z'] : ['' => 'Newest first', 'due' => 'Due soonest', 'weak' => 'Weakest first', 'word' => 'A to Z'] as $k => $label): ?>
                <option value="<?= $k ?>" <?= ($filters['sort'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button class="btn btn-outline-secondary">Apply</button></noscript>
    </form>
</div>

<?php if (! $rows && $isNew): ?>
    <div class="empty">You’ve learned every word that matches these filters. <a href="<?= base_url('words/new') ?>">Add a new word</a></div>
<?php elseif (! $rows): ?>
    <div class="empty"><?= $filters['due'] ? 'Nothing is due here right now.' : 'No words match these filters yet.' ?> <a href="<?= base_url('words/new') ?>">Add a word</a></div>
<?php else: ?>
<div class="list">
    <?php foreach ($rows as $r):
        $sub = implode(', ', array_filter([$r['reading'] !== $r['word'] ? $r['reading'] : null, $r['romanization']])); ?>
        <div class="item<?= $isNew ? ' new' : '' ?>">
            <?= lang_badge($r['language_code']) ?>
            <a class="w" href="<?= base_url('words/' . $r['id']) ?>"><?= hw($r['word'], $r['language_code']) ?><?php if ($sub): ?><span class="r"><?= esc($sub) ?></span><?php endif ?></a>
            <span class="mean"><?= esc($meanings[$r['id']] ?? '') ?></span>
            <span class="pos"><?= $r['pos_id'] ? esc(pos_label((int) $r['pos_id'])) : '' ?></span>
            <?php if ($isNew): ?>
                <form method="post" action="<?= base_url('words/' . $r['id'] . '/learn') ?>"><?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-plus-lg" aria-hidden="true"></i> Learn</button>
                </form>
            <?php else: ?>
                <?= box_badge($r['box']) ?>
                <span class="when"><?= due_label($r['due_at']) ?></span>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</div>
<?php if ($pages > 1): ?>
    <nav class="mt-3" aria-label="Pages"><ul class="pagination justify-content-center">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $url(['page' => $page - 1]) ?>">Previous</a></li>
        <li class="page-item disabled"><span class="page-link"><?= $page ?> of <?= $pages ?></span></li>
        <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $url(['page' => $page + 1]) ?>">Next</a></li>
    </ul></nav>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
