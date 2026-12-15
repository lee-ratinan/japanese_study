<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= esc($word['word']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $langs = (new \App\Models\ReferenceModel())->languages();
$hasReading = lang_has_reading($word['language_code']); ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4"><div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                    <div class="mb-2"><?= lang_badge($word['language_code']) ?> <span class="text-body-secondary small ms-1"><?= esc($language['name_en']) ?></span></div>
                    <?= hw($word['word'], $word['language_code'], 'hw word-big d-block') ?>
                    <div class="word-reading mt-1">
                        <?php if ($hasReading && $word['reading'] && $word['reading'] !== $word['word']): ?><span class="cjk"><?= esc($word['reading']) ?></span><?php endif ?>
                        <?php if ($word['romanization']): ?><span class="ms-2"><?= esc($word['romanization']) ?></span><?php endif ?>
                    </div>
                    <div class="mt-2">
                        <?php if ($pos): ?><span class="pos-chip"><?= esc($pos['parent_name'] ? $pos['parent_name'] . ', ' : '') ?><?= esc($pos['name_en']) ?></span><?php endif ?>
                        <?php if ($word['level']): ?><span class="pos-chip"><?= esc($word['level']) ?></span><?php endif ?>
                    </div>
                </div>
                <a href="<?= base_url('words/' . $word['id'] . '/edit') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
            </div>

            <h2 class="sub">Meanings</h2>
            <ol class="meaning-list fs-5 mb-0">
                <?php foreach ($meanings as $m): ?>
                    <li>
                        <?= esc($m['meaning_en']) ?>
                        <?php if (! empty($related[$m['id']])): ?>
                            <div class="small mt-1">
                                <?php foreach ($related[$m['id']] as $r): ?>
                                    <a href="<?= base_url('words/' . $r['id']) ?>" class="me-3 text-decoration-none">
                                        <?= lang_badge($r['language_code']) ?> <?= hw($r['word'], $r['language_code'], 'hw fs-5') ?>
                                        <span class="text-body-secondary"><?= esc(lang_has_reading($r['language_code']) && $r['reading'] && $r['reading'] !== $r['word'] ? $r['reading'] : ($r['romanization'] ?? '')) ?></span>
                                    </a>
                                <?php endforeach ?>
                            </div>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>

            <?php if ($word['note']): ?>
                <h2 class="sub">Note</h2>
                <p class="explanation mb-0"><?= esc($word['note']) ?></p>
            <?php endif ?>
        </div></div>

        <?php if ($forms): ?>
        <div class="card"><div class="card-header">Forms</div>
            <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <tbody>
                    <tr><td class="text-body-secondary" style="width:40%">Dictionary form</td><td><?= hw($word['word'], $word['language_code'], 'hw word-cell') ?></td><?php if ($hasReading): ?><td class="reading-cell"><?= esc($word['reading'] ?? '') ?></td><?php endif ?></tr>
                    <?php foreach ($forms as $f): ?>
                        <tr><td class="text-body-secondary"><?= esc($f['type_name']) ?></td><td><?= hw($f['form'], $word['language_code'], 'hw word-cell') ?></td><?php if ($hasReading): ?><td class="reading-cell"><?= esc($f['reading'] ?? '') ?></td><?php endif ?></tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endif ?>
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <?php if ($progress): ?>
                <div class="fw-semibold mb-2"><i class="bi bi-check2-circle" style="color:var(--ok)"></i> In your list</div>
                <dl class="row small mb-3">
                    <dt class="col-6 fw-normal text-body-secondary">Learned</dt><dd class="col-6"><?= date('j M Y', strtotime($progress['created_at'])) ?></dd>
                    <dt class="col-6 fw-normal text-body-secondary">Strength</dt><dd class="col-6"><?= box_badge($progress['box']) ?></dd>
                    <dt class="col-6 fw-normal text-body-secondary">Next review</dt><dd class="col-6"><?= due_label($progress['due_at']) ?></dd>
                    <dt class="col-6 fw-normal text-body-secondary">Right / wrong</dt><dd class="col-6"><?= (int) $progress['correct_count'] ?> / <?= (int) $progress['wrong_count'] ?></dd>
                </dl>
                <form method="post" action="<?= base_url('words/' . $word['id'] . '/forget') ?>" onsubmit="return confirm('Remove from your list? Your review history for it is lost.')"><?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-secondary w-100">Remove from my list</button>
                </form>
            <?php else: ?>
                <p class="mb-3">This word is in the shared dictionary but not in your list.</p>
                <form method="post" action="<?= base_url('words/' . $word['id'] . '/learn') ?>"><?= csrf_field() ?>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> I learned this</button>
                </form>
            <?php endif ?>
        </div></div>
        <a href="<?= base_url('words/new?lang=' . rawurlencode($word['language_code'])) ?>" class="btn btn-link mt-2 px-0"><i class="bi bi-plus-lg"></i> Add another word</a>
    </div>
</div>
<?= $this->endSection() ?>
