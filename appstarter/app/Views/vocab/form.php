<?= $this->extend('layout') ?>
<?= $this->section('title') ?><?= $id ? 'Edit ' . esc($word['word']) : 'Add a word' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$v = fn (string $k) => old($k) ?? ($word[$k] ?? '');
$lang = $v('language_code') ?: 'ja';
$oldForms = old('forms');
?>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h1 class="page-title h3"><?= $id ? 'Edit word' : 'Add a word you learned' ?></h1>
        <p class="text-body-secondary mb-0"><?= $id ? 'Changes apply to the shared dictionary, for every user.' : 'It goes into the shared dictionary and into your review list.' ?></p>
    </div>
    <?php if ($id): ?><a href="<?= base_url('words/' . $id) ?>" class="btn btn-link">Cancel</a><?php endif ?>
</div>

<form method="post" action="<?= base_url($id ? 'words/' . $id : 'words') ?>" id="word-form" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4"><div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Language</label>
                    <div class="d-flex flex-wrap gap-2" id="lang-picker">
                        <?php foreach ($languages as $code => $l): ?>
                            <input type="radio" class="btn-check" name="language_code" id="lang-<?= esc($code) ?>" value="<?= esc($code) ?>" <?= $lang === $code ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="lang-<?= esc($code) ?>"><?= esc($l['name_en']) ?> <span class="cjk opacity-75"><?= esc($l['native_name']) ?></span></label>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="word" id="word-label">Word</label>
                        <input class="form-control form-control-lg cjk" id="word" name="word" value="<?= esc($v('word')) ?>" required autofocus>
                        <div class="form-text" id="word-help"></div>
                    </div>
                    <div class="col-md-6" id="reading-wrap">
                        <label class="form-label" for="reading" id="reading-label">Reading</label>
                        <div class="input-group input-group-lg">
                            <input class="form-control cjk" id="reading" name="reading" value="<?= esc($v('reading')) ?>">
                            <button type="button" class="btn btn-outline-primary" id="fill-reading" hidden disabled title="Fill in the reading from the word" aria-label="Fill in the reading from the word"><i class="bi bi-stars" aria-hidden="true"></i></button>
                        </div>
                        <div class="form-text" id="reading-status" role="status" aria-live="polite"></div>
                    </div>
                    <div class="col-md-6" id="romanization-wrap">
                        <label class="form-label" for="romanization" id="romanization-label">Romanization</label>
                        <input class="form-control" id="romanization" name="romanization" value="<?= esc($v('romanization')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="pos_id">Part of speech</label>
                        <select class="form-select" id="pos_id" name="pos_id">
                            <option value="">—</option>
                            <?php foreach ($pos as $p): ?>
                                <option value="<?= $p['id'] ?>" data-lang="<?= esc($p['language_code'] ?? '') ?>" data-conj="<?= esc($p['conjugation'] ?? '') ?>"
                                    <?= (string) $v('pos_id') === (string) $p['id'] ? 'selected' : '' ?>>
                                    <?= $p['parent_id'] ? '&nbsp;&nbsp;&nbsp;' : '' ?><?= esc($p['name_en']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="level">Level <span class="text-body-secondary fw-normal">(optional)</span></label>
                        <input class="form-control" id="level" name="level" value="<?= esc($v('level')) ?>" placeholder="N5, TOCFL A1, lesson 3…" list="level-list">
                        <datalist id="level-list"><option>N5</option><option>N4</option><option>N3</option><option>N2</option><option>N1</option></datalist>
                    </div>
                </div>
            </div></div>

            <div class="card mb-4" id="forms-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Other forms</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="gen-forms"><i class="bi bi-magic"></i> Fill in from dictionary form</button>
                </div>
                <div class="card-body">
                    <p class="small text-body-secondary" id="forms-hint">Pick a verb group or adjective type, then fill in the forms automatically. Check them, and fix any exception. Leave a box empty to skip that form.</p>
                    <?php foreach ($formTypes as $fLang => $types): ?>
                        <div class="forms-grid" data-forms-lang="<?= esc($fLang) ?>">
                            <?php foreach ($types as $t):
                                $cur = $oldForms[$t['id']] ?? $forms[$t['id']] ?? []; ?>
                                <div>
                                    <label class="form-label small mb-1"><?= esc($t['name_en']) ?></label>
                                    <div class="input-group input-group-sm">
                                        <input class="form-control" name="forms[<?= $t['id'] ?>][form]" data-form="<?= $t['id'] ?>" value="<?= esc($cur['form'] ?? '') ?>" placeholder="form">
                                        <?php if (lang_has_reading($fLang)): ?>
                                        <input class="form-control" name="forms[<?= $t['id'] ?>][reading]" data-form-reading="<?= $t['id'] ?>" value="<?= esc($cur['reading'] ?? '') ?>" placeholder="reading">
                                        <?php endif ?>
                                    </div>
                                </div>
                            <?php endforeach ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4"><div class="card-body">
                <label class="form-label">English meanings</label>
                <p class="small text-body-secondary">Meanings are shared across languages. Pick a suggestion to link this word to words in other languages with the same meaning.</p>
                <div id="meanings">
                    <?php foreach ($meanings as $m): ?>
                        <div class="input-group meaning-row">
                            <input class="form-control" name="meanings[]" value="<?= esc($m) ?>" list="meaning-suggest" placeholder="e.g. to eat">
                            <button type="button" class="btn btn-outline-secondary remove-meaning" aria-label="Remove"><i class="bi bi-x-lg"></i></button>
                        </div>
                    <?php endforeach ?>
                </div>
                <datalist id="meaning-suggest"></datalist>
                <button type="button" class="btn btn-sm btn-link px-0 mt-2" id="add-meaning"><i class="bi bi-plus-lg"></i> Another meaning</button>
            </div></div>

            <div class="card mb-4"><div class="card-body">
                <label class="form-label" for="note">Note <span class="text-body-secondary fw-normal">(optional)</span></label>
                <textarea class="form-control" id="note" name="note" rows="4" placeholder="Where you saw it, example sentence, kanji tips…"><?= esc($v('note')) ?></textarea>
            </div></div>

            <div class="d-grid gap-2">
                <button class="btn btn-primary btn-lg" name="then" value="show"><?= $id ? 'Save changes' : 'Save' ?></button>
                <?php if (! $id): ?><button class="btn btn-outline-primary" name="then" value="another">Save and add another</button><?php endif ?>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const LANGS = <?= json_encode($languages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const NO_READING = <?= json_encode(LANGS_WITHOUT_READING) ?>;
const AUTO_READING = <?= json_encode(\App\Libraries\GeminiReader::languages()) ?>;
const HELP = {
    ja: 'Use the dictionary (jisho) form: 食べる, not 食べます.',
    'zh-TW': 'Traditional characters, e.g. 學習.',
    yue: 'Traditional characters, e.g. 食飯.'
};
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
const lang = () => $('input[name=language_code]:checked').value;

function applyLanguage() {
    const l = LANGS[lang()];
    const noReading = NO_READING.includes(lang());
    $('#reading-wrap').hidden = noReading;
    $('#reading').disabled = noReading;   // disabled fields are not submitted
    $('#fill-reading').hidden = !AUTO_READING.includes(lang());
    $('#reading-status').textContent = '';
    updateFillButton();
    $('#reading-label').textContent ='Reading' + (l.reading_label ? ' (' + l.reading_label + ')' : '');
    $('#romanization-wrap').hidden = !l.romanization_label;
    $('#romanization-label').textContent = l.romanization_label || 'Romanization';
    $('#word-help').textContent = HELP[lang()] || '';
    // language-specific parts of speech (e.g. Group 1 verb) only show for that language
    $$('#pos_id option[data-lang]').forEach(o => {
        const ok = !o.dataset.lang || o.dataset.lang === lang();
        o.hidden = !ok;
        if (!ok && o.selected) $('#pos_id').value = '';
    });
    const grids = $$('[data-forms-lang]');
    grids.forEach(g => g.hidden = g.dataset.formsLang !== lang());
    $('#forms-card').hidden = !grids.some(g => !g.hidden);
}

// fill the reading from Gemini (only for languages in AUTO_READING, and only once a word is typed)
let fillingReading = false;
function updateFillButton() {
    $('#fill-reading').disabled = fillingReading || !$('#word').value.trim();
}
async function fillReading() {
    const btn = $('#fill-reading'), status = $('#reading-status');
    if (!AUTO_READING.includes(lang()) || !$('#word').value.trim()) return;
    if ($('#reading').value.trim() && !confirm('Replace the reading you typed?')) return;
    fillingReading = true;
    updateFillButton();
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
    status.textContent = 'Getting the reading…';
    try {
        const params = new URLSearchParams({ lang: lang(), word: $('#word').value.trim() });
        const res = await fetch('<?= base_url('api/reading') ?>?' + params, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Could not get a reading.');
        $('#reading').value = data.reading;
        status.textContent = 'Filled in. Check it before you save.';
    } catch (e) {
        status.textContent = e.message;
    } finally {
        fillingReading = false;
        btn.innerHTML = '<i class="bi bi-stars" aria-hidden="true"></i>';
        updateFillButton();
    }
}
$('#word').addEventListener('input', updateFillButton);
$('#fill-reading').addEventListener('click', fillReading);

function formInputs() {
    return $$('[data-forms-lang="' + lang() + '"] input');
}

let autoFilled = false;
async function generateForms(force) {
    const opt = $('#pos_id').selectedOptions[0];
    if (!opt || !opt.dataset.conj || !$('#word').value.trim()) {
        if (force) alert('Enter the word and choose a verb group or adjective type first.');
        return;
    }
    const filled = formInputs().some(i => i.value.trim());
    if (filled && !autoFilled && !force) return;           // never overwrite what the user typed
    if (filled && force && !autoFilled && !confirm('Replace the forms you typed?')) return;
    const params = new URLSearchParams({ word: $('#word').value, reading: $('#reading').value, pos_id: opt.value });
    const res = await fetch('<?= base_url('api/conjugate') ?>?' + params);
    const data = await res.json();
    formInputs().forEach(i => i.value = '');
    for (const [id, f] of Object.entries(data.forms)) {
        const a = $('[data-form="' + id + '"]'), b = $('[data-form-reading="' + id + '"]');
        if (a) a.value = f.form;
        if (b) b.value = f.reading || '';
    }
    autoFilled = true;
}

$$('input[name=language_code]').forEach(r => r.addEventListener('change', applyLanguage));
$('#pos_id').addEventListener('change', () => generateForms(false));
$('#gen-forms').addEventListener('click', () => generateForms(true));
['#word', '#reading'].forEach(s => $(s).addEventListener('change', () => autoFilled && generateForms(false)));
formInputs().forEach(i => i.addEventListener('input', () => autoFilled = false));
document.addEventListener('input', e => { if (e.target.matches('[data-forms-lang] input')) autoFilled = false; });

// meanings: add / remove rows, suggestions from the shared meaning table
$('#add-meaning').addEventListener('click', () => {
    const row = $('.meaning-row').cloneNode(true);
    row.querySelector('input').value = '';
    $('#meanings').appendChild(row);
    row.querySelector('input').focus();
});
$('#meanings').addEventListener('click', e => {
    const btn = e.target.closest('.remove-meaning');
    if (!btn) return;
    if ($$('.meaning-row').length > 1) btn.closest('.meaning-row').remove();
    else btn.closest('.meaning-row').querySelector('input').value = '';
});
let timer;
$('#meanings').addEventListener('input', e => {
    if (e.target.name !== 'meanings[]') return;
    clearTimeout(timer);
    const q = e.target.value.trim();
    if (q.length < 2) return;
    timer = setTimeout(async () => {
        const list = await (await fetch('<?= base_url('api/meanings') ?>?q=' + encodeURIComponent(q))).json();
        $('#meaning-suggest').innerHTML = '';
        list.forEach(m => { const o = document.createElement('option'); o.value = m; $('#meaning-suggest').appendChild(o); });
    }, 200);
});

applyLanguage();
</script>
<?= $this->endSection() ?>
