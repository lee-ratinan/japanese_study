<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Change password<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="auth-wrap">
    <img class="logo" src="<?= base_url('favicon.svg') ?>" alt="">
    <h1 class="h3 fw-bold text-center mb-4">Change password</h1>
    <div class="card"><div class="card-body p-4">
        <form method="post" action="<?= base_url('password') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="username" value="<?= esc(session('username')) ?>" autocomplete="username">
            <div class="mb-3">
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-control" id="current_password" type="password" name="current_password" autocomplete="current-password" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password</label>
                <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" minlength="6" required>
                <div class="form-text">At least 6 characters.</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password2">New password again</label>
                <input class="form-control" id="password2" type="password" name="password2" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100">Change password</button>
        </form>
    </div></div>
    <p class="text-center mt-3 small"><a href="<?= base_url('/') ?>">Cancel</a></p>
</div>
<?= $this->endSection() ?>
