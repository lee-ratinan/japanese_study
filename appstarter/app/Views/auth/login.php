<?= $this->extend('layout') ?>
<?= $this->section('title') ?>Log in<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="auth-wrap">
    <div class="text-center mb-4">
        <div class="brand-mark mx-auto mb-2" style="width:3rem;height:3rem;font-size:1.5rem;border-radius:.8rem">言</div>
        <h1 class="h4 fw-bold">Kotoba</h1>
        <p class="text-body-secondary">Your words in Japanese, Mandarin, Cantonese and more.</p>
    </div>
    <div class="card"><div class="card-body p-4">
        <form method="post" action="<?= base_url('login') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= esc($next ?? '') ?>">
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="<?= esc(old('username')) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100">Log in</button>
        </form>
    </div></div>
    <?php if (filter_var(env('study.allowRegistration', true), FILTER_VALIDATE_BOOL)): ?>
        <p class="text-center mt-3 small">No account yet? <a href="<?= base_url('register') ?>">Create one</a></p>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
