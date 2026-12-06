<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= esc($g['pattern']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="mb-2"><?= lang_badge($g['language_code']) ?> <?php if ($g['level']): ?><span class="pos-chip"><?= esc($g['level']) ?></span><?php endif ?></div>
                    <div class="word-big" style="font-size:2.4rem"><?= esc($g['pattern']) ?></div>
                    <div class="fs-5 mt-1"><?= esc($g['meaning_en']) ?></div>
                    <?php if ($g['connection']): ?><div class="text-body-secondary cjk mt-1"><i class="bi bi-link-45deg"></i> <?= esc($g['connection']) ?></div><?php endif ?>
                </div>
                <a href="<?= base_url('grammar/' . $g['id'] . '/edit') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
            </div>
            <?php if ($g['explanation']): ?>
                <h2 class="h6 mt-4 text-body-secondary text-uppercase small fw-semibold">Explanation</h2>
                <div class="explanation"><?= esc($g['explanation']) ?></div>
            <?php endif ?>
            <?php if ($examples): ?>
                <h2 class="h6 mt-4 text-body-secondary text-uppercase small fw-semibold">Examples</h2>
                <?php foreach ($examples as $ex): ?>
                    <div class="py-2 border-bottom">
                        <div class="example-sentence"><?= esc($ex['sentence']) ?></div>
                        <?php if ($ex['reading']): ?><div class="small text-body-secondary cjk"><?= esc($ex['reading']) ?></div><?php endif ?>
                        <?php if ($ex['translation_en']): ?><div><?= esc($ex['translation_en']) ?></div><?php endif ?>
                    </div>
                <?php endforeach ?>
            <?php endif ?>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <?php if ($progress): ?>
                <div class="fw-semibold mb-2"><i class="bi bi-check2-circle text-success"></i> In your list</div>
                <p class="small mb-3"><?= box_badge($progress['box']) ?> <?= due_label($progress['due_at']) ?></p>
                <form method="post" action="<?= base_url('grammar/' . $g['id'] . '/forget') ?>"><?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-secondary w-100">Remove from my list</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= base_url('grammar/' . $g['id'] . '/learn') ?>"><?= csrf_field() ?>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> I learned this</button>
                </form>
            <?php endif ?>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
