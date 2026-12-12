<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Quiz<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="page-title">Quiz</h1>
<p class="lede mb-4" style="max-width:65ch">Questions come from your own list, the most overdue first. Right answers push a word's next review further away; a wrong answer brings it back soon.</p>
<form method="post" action="<?= base_url('quiz/start') ?>">
    <?= csrf_field() ?>
    <div class="row g-3 mb-4">
        <?php foreach ($modes as $key => [$name, $desc]): ?>
            <div class="col-md-6 col-lg-4">
                <label class="mode-card d-block">
                    <input type="radio" name="mode" value="<?= $key ?>" <?= $last['mode'] === $key ? 'checked' : '' ?>>
                    <div class="card"><div class="card-body">
                        <div class="fw-bold mb-1"><?= esc($name) ?></div>
                        <div class="text-quiet"><?= esc($desc) ?></div>
                    </div></div>
                </label>
            </div>
        <?php endforeach ?>
    </div>
    <div class="card mb-4"><div class="card-body row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label" for="lang">Language</label>
            <select class="form-select" name="lang" id="lang">
                <?php foreach ($languages as $code => $l):
                    $n = $stats['by_language'][$code]['total'] ?? 0; $d = $stats['by_language'][$code]['due'] ?? 0; ?>
                    <option value="<?= esc($code) ?>" <?= $last['lang'] === $code ? 'selected' : '' ?>><?= esc($l['name_en']) ?> (<?= (int) $n ?> words, <?= (int) $d ?> due)</option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3" id="lang2-wrap">
            <label class="form-label" for="lang2">Answer in</label>
            <select class="form-select" name="lang2" id="lang2">
                <?php foreach ($languages as $code => $l): ?>
                    <option value="<?= esc($code) ?>" <?= ($last['lang2'] ?? '') === $code ? 'selected' : '' ?>><?= esc($l['name_en']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3" id="pos-wrap">
            <label class="form-label" for="pos">Only</label>
            <select class="form-select" name="pos" id="pos">
                <option value="">All words</option>
                <?php foreach ($pos as $p): ?><option value="<?= $p['id'] ?>" <?= (string) ($last['pos'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>><?= $p['parent_id'] ? '&nbsp;&nbsp;&nbsp;' : '' ?><?= esc($p['name_en']) ?></option><?php endforeach ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="count">Questions</label>
            <select class="form-select" name="count" id="count">
                <?php foreach ([5, 10, 20, 30, 50] as $n): ?><option <?= (int) $last['count'] === $n ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?>
            </select>
        </div>
        <div class="col-md-auto">
            <div class="form-check mb-2 text-nowrap">
                <input class="form-check-input" type="checkbox" name="due_only" value="1" id="due_only" <?= ! empty($last['due_only']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="due_only">Due only</label>
            </div>
        </div>
    </div></div>
    <button class="btn btn-primary btn-lg px-5"><i class="bi bi-play-fill" aria-hidden="true"></i> Start quiz</button>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function sync() {
    const mode = document.querySelector('input[name=mode]:checked').value;
    document.getElementById('lang2-wrap').hidden = mode !== 'cross';
    document.getElementById('pos-wrap').hidden = mode === 'grammar';
}
document.querySelectorAll('input[name=mode]').forEach(r => r.addEventListener('change', sync));
sync();
</script>
<?= $this->endSection() ?>
