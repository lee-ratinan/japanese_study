<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Create account<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="auth-wrap">
    <img class="logo" src="<?= base_url('favicon.svg') ?>" alt="">
    <h1 class="h3 fw-bold text-center mb-4">Create an account</h1>
    <div class="card"><div class="card-body p-4">
        <form method="post" action="<?= base_url('register') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= esc(old('username')) ?>" autocomplete="username" required autofocus>
                <div class="form-text">Letters, numbers, - and _ only.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="display_name">Display name</label>
                <input class="form-control" id="display_name" name="display_name" value="<?= esc(old('display_name')) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" minlength="6" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password2">Password again</label>
                <input class="form-control" id="password2" type="password" name="password2" autocomplete="new-password" required>
            </div>
            <fieldset class="mb-4">
                <legend class="form-label fs-6 mb-2">Language to study</legend>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($languages as $code => $l): ?>
                        <input type="radio" class="btn-check" name="language" id="lang-<?= esc($code, 'attr') ?>" value="<?= esc($code, 'attr') ?>" <?= old('language') === $code ? 'checked' : '' ?> required>
                        <label class="btn btn-outline-primary btn-sm" for="lang-<?= esc($code, 'attr') ?>"><?= esc($l['name_en']) ?></label>
                    <?php endforeach ?>
                </div>
                <div class="form-text">You can add more later on your profile.</div>
            </fieldset>
            <button class="btn btn-primary w-100">Create account</button>
        </form>
    </div></div>
    <p class="text-center mt-3 small">Already have one? <a href="<?= base_url('login') ?>">Log in</a></p>
</div>
<?= $this->endSection() ?>
