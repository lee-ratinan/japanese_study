<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Profile<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $current = avatar_url($user['avatar'] ?? null); $initial = mb_strtoupper(mb_substr((string) $user['display_name'], 0, 1)); ?>
<div class="auth-wrap">
    <h1 class="h3 fw-bold text-center mb-4">Profile</h1>
    <div class="card"><div class="card-body p-4">
        <form id="profile-form" method="post" action="<?= base_url('profile') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="pic-edit mb-4">
                <div class="pic-frame" id="pic-frame">
                    <?php if ($current): ?>
                        <img id="pic-current" src="<?= esc($current) ?>" alt="Your profile picture" width="600" height="600">
                    <?php else: ?>
                        <span id="pic-current" class="pic-initial" aria-hidden="true"><?= esc($initial) ?></span>
                    <?php endif ?>
                    <canvas id="pic-canvas" width="600" height="600" hidden aria-label="New profile picture preview. Drag to move it."></canvas>
                    <div class="pic-busy" id="pic-busy" hidden><span class="spinner-border" aria-hidden="true"></span><span class="visually-hidden">Converting picture…</span></div>
                </div>

                <div class="pic-zoom" id="pic-zoom" hidden>
                    <label class="form-label small mb-1" for="zoom"><i class="bi bi-zoom-in" aria-hidden="true"></i> Zoom · drag the picture to move it</label>
                    <input class="form-range" type="range" id="zoom" min="1" max="4" step="0.01" value="1">
                </div>

                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    <label class="btn btn-outline-secondary btn-sm mb-0" for="avatar"><i class="bi bi-image" aria-hidden="true"></i> <?= $current ? 'Change picture' : 'Choose picture' ?></label>
                    <input class="visually-hidden" type="file" id="avatar" name="avatar"
                           accept="image/jpeg,image/png,image/heic,image/heif,.jpg,.jpeg,.png,.heic,.heif">
                    <?php if ($current): ?>
                        <button class="btn btn-outline-danger btn-sm" id="pic-remove" name="remove_avatar" value="1" formnovalidate><i class="bi bi-trash" aria-hidden="true"></i> Remove</button>
                    <?php endif ?>
                    <button type="button" class="btn btn-link btn-sm" id="pic-cancel" hidden>Undo</button>
                </div>
                <div class="form-text text-center" id="pic-help">JPG, PNG or HEIC. Saved as a 600×600 square.</div>
                <div class="text-danger small text-center" id="pic-error" role="alert"></div>
            </div>

            <div class="mb-4">
                <label class="form-label" for="display_name">Display name</label>
                <input class="form-control" id="display_name" name="display_name" value="<?= esc(old('display_name', $user['display_name'])) ?>" maxlength="100" required>
                <div class="form-text">Username: @<?= esc($user['username']) ?></div>
            </div>
            <fieldset class="mb-4">
                <legend class="form-label fs-6 mb-1">My languages</legend>
                <p class="form-text mt-0 mb-2">Languages you untick are hidden from your word list, home page and leaderboard. Your words and progress are kept, and come back when you tick the language again.</p>
                <?php $picked = old('languages') ?? $mine; ?>
                <ul class="list-unstyled my-langs mb-0">
                    <?php foreach ($languages as $code => $l): $n = $counts[$code] ?? 0; ?>
                        <li class="form-check">
                            <input class="form-check-input" type="checkbox" name="languages[]" value="<?= esc($code, 'attr') ?>" id="ml-<?= esc($code, 'attr') ?>" <?= in_array($code, $picked, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="ml-<?= esc($code, 'attr') ?>">
                                <?= lang_badge($code) ?> <?= esc($l['name_en']) ?> <span class="text-body-secondary"><?= esc($l['native_name']) ?><?= $n ? ' · ' . $n . ($n === 1 ? ' word' : ' words') : '' ?></span>
                            </label>
                        </li>
                    <?php endforeach ?>
                </ul>
            </fieldset>
            <button class="btn btn-primary w-100" id="pic-save">Save profile</button>
        </form>
    </div></div>
    <p class="text-center mt-3 small"><a href="<?= base_url('password') ?>">Change password</a> · <a href="<?= base_url('/') ?>">Back home</a></p>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const SIZE = 600;
    const HEIC_LIB = 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js';
    const form = document.getElementById('profile-form');
    const input = document.getElementById('avatar');
    const canvas = document.getElementById('pic-canvas');
    const ctx = canvas.getContext('2d');
    const current = document.getElementById('pic-current');
    const busy = document.getElementById('pic-busy');
    const zoomBox = document.getElementById('pic-zoom');
    const zoom = document.getElementById('zoom');
    const cancel = document.getElementById('pic-cancel');
    const errorBox = document.getElementById('pic-error');
    const save = document.getElementById('pic-save');

    let img = null;           // decoded source image
    let cx = 0, cy = 0;       // centre of the crop, in source pixels
    let ready = false;        // a new picture is ready to upload

    const isHeic = f => /^image\/hei[cf]/.test(f.type) || /\.hei[cf]$/i.test(f.name);

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            if (window.heic2any) return resolve();
            const s = document.createElement('script');
            s.src = src; s.onload = resolve; s.onerror = () => reject(new Error('lib'));
            document.head.appendChild(s);
        });
    }

    // <img> decoding applies EXIF rotation; Safari also decodes HEIC natively.
    async function decodeBlob(blob) {
        const url = URL.createObjectURL(blob);
        const el = new Image();
        el.src = url;
        try { await el.decode(); return el; } finally { URL.revokeObjectURL(url); }
    }

    async function decode(file) {
        try { return await decodeBlob(file); } catch (e) { if (!isHeic(file)) throw e; }
        await loadScript(HEIC_LIB);
        const out = await window.heic2any({ blob: file, toType: 'image/jpeg', quality: 0.92 });
        return decodeBlob(Array.isArray(out) ? out[0] : out);
    }

    // scale from source pixels to output pixels
    const scale = () => SIZE / Math.min(img.naturalWidth, img.naturalHeight) * Number(zoom.value);

    function draw() {
        const side = SIZE / scale();
        const half = side / 2;
        cx = Math.min(Math.max(cx, half), img.naturalWidth - half);
        cy = Math.min(Math.max(cy, half), img.naturalHeight - half);
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, SIZE, SIZE);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, cx - half, cy - half, side, side, 0, 0, SIZE, SIZE);
    }

    function showNew(on) {
        canvas.hidden = !on;
        current.hidden = on;
        zoomBox.hidden = !on;
        cancel.hidden = !on;
    }

    function reset() {
        img = null; ready = false;
        input.value = '';
        zoom.value = 1;
        showNew(false);
    }

    input.addEventListener('change', async () => {
        const file = input.files[0];
        errorBox.textContent = '';
        if (!file) return reset();
        if (!/^image\/(jpeg|png|hei[cf])$/.test(file.type) && !/\.(jpe?g|png|hei[cf])$/i.test(file.name)) {
            reset();
            errorBox.textContent = 'Choose a JPG, PNG or HEIC picture.';
            return;
        }
        busy.hidden = false; save.disabled = true;
        try {
            img = await decode(file);
            cx = img.naturalWidth / 2; cy = img.naturalHeight / 2;
            zoom.value = 1;
            draw();
            showNew(true);
            ready = true;
        } catch (e) {
            reset();
            errorBox.textContent = isHeic(file)
                ? 'This HEIC picture could not be converted. Try exporting it as JPG first.'
                : 'This picture could not be opened.';
        } finally {
            busy.hidden = true; save.disabled = false;
        }
    });

    zoom.addEventListener('input', () => img && draw());
    cancel.addEventListener('click', () => { reset(); errorBox.textContent = ''; });

    // drag to move the crop
    let drag = null;
    canvas.addEventListener('pointerdown', e => {
        drag = { x: e.clientX, y: e.clientY };
        canvas.setPointerCapture(e.pointerId);
    });
    canvas.addEventListener('pointermove', e => {
        if (!drag || !img) return;
        const k = SIZE / canvas.getBoundingClientRect().width / scale();
        cx -= (e.clientX - drag.x) * k;
        cy -= (e.clientY - drag.y) * k;
        drag = { x: e.clientX, y: e.clientY };
        draw();
    });
    ['pointerup', 'pointercancel'].forEach(t => canvas.addEventListener(t, () => { drag = null; }));
    canvas.addEventListener('wheel', e => {
        if (!img) return;
        e.preventDefault();
        zoom.value = Math.min(4, Math.max(1, Number(zoom.value) - e.deltaY * 0.002));
        draw();
    }, { passive: false });

    // Replace the picked file with the cropped 600×600 WebP, then submit as normal.
    form.addEventListener('submit', e => {
        if (e.submitter && e.submitter.name === 'remove_avatar') { input.value = ''; return; }
        if (!ready) return;
        e.preventDefault();
        save.disabled = true;
        canvas.toBlob(blob => {
            if (!blob) { save.disabled = false; errorBox.textContent = 'The picture could not be converted.'; return; }
            // Browsers without WebP encoding hand back PNG; the server converts that to WebP.
            const ext = blob.type === 'image/webp' ? 'webp' : 'png';
            const dt = new DataTransfer();
            dt.items.add(new File([blob], 'avatar.' + ext, { type: blob.type }));
            input.files = dt.files;
            form.submit();
        }, 'image/webp', 0.9);
    });
})();
</script>
<?= $this->endSection() ?>
