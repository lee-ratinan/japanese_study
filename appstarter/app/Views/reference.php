<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Reference<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="ref-page">
    <div class="mb-4">
        <h1 class="mb-1">Reference</h1>
        <p class="lede">Writing-system charts to keep open while you study. Tap any character on a chart to hear it.</p>
    </div>

    <ul class="ref-cards list-unstyled">
        <?php foreach ($pages as $p): ?>
            <li>
                <a class="ref-card strip" href="<?= base_url($p['path']) ?>" style="--c: var(--l-<?= esc($p['lang'], 'attr') ?>)">
                    <span class="ref-sample" lang="<?= esc($p['lang'], 'attr') ?>" aria-hidden="true">
                        <?php foreach ($p['sample'] as $ch): ?><span><?= esc($ch) ?></span><?php endforeach ?>
                    </span>
                    <span class="ref-text">
                        <span class="ref-title"><?= lang_badge($p['lang']) ?> <b><?= esc($p['title']) ?></b> <small lang="<?= esc($p['lang'], 'attr') ?>"><?= esc($p['native']) ?></small></span>
                        <span class="ref-sum"><?= esc($p['summary']) ?></span>
                    </span>
                    <i class="bi bi-arrow-right ref-go" aria-hidden="true"></i>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</div>
<?= $this->endSection() ?>
