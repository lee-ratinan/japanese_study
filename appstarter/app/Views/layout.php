<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->renderSection("title") ?: "Study" ?> · Benkyō</title>
    <link rel="icon" href="<?= base_url("favicon.svg") ?>" type="image/svg+xml">
    <link rel="icon" href="<?= base_url("favicon.ico") ?>" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="<?= base_url("apple-touch-icon.png") ?>">
    <meta name="theme-color" content="#EF7D22">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+JP:wght@400;500;700&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url("css/study.css") ?>?v=2" rel="stylesheet">
</head>
<body>
<?php if (session('user_id')): ?>
<nav class="navbar navbar-expand-lg app-nav">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('/') ?>"><span class="brand-mark">勉</span> Benkyō</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <?php $path = '/' . trim(uri_string(), '/'); ?>
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link<?= $path === '/' ? ' active' : '' ?>" href="<?= base_url('/') ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link<?= str_starts_with($path, '/words') && $path !== '/words/new' ? ' active' : '' ?>" href="<?= base_url('words') ?>">My words</a></li>
                <li class="nav-item"><a class="nav-link<?= str_starts_with($path, '/grammar') ? ' active' : '' ?>" href="<?= base_url('grammar') ?>">Grammar</a></li>
                <li class="nav-item"><a class="nav-link<?= str_starts_with($path, '/quiz') ? ' active' : '' ?>" href="<?= base_url('quiz') ?>">Quiz</a></li>
            </ul>
            <form class="nav-search me-lg-3 my-2 my-lg-0" action="<?= base_url('search') ?>" method="get" role="search">
                <i class="bi bi-search"></i>
                <input class="form-control" type="search" name="q" placeholder="Search word, reading, meaning…" value="<?= esc($_GET['q'] ?? '') ?>" aria-label="Search">
            </form>
            <a class="btn btn-primary btn-sm me-lg-3 mb-2 mb-lg-0" href="<?= base_url('words/new') ?>"><i class="bi bi-plus-lg"></i> Add word</a>
            <div class="dropdown">
                <button class="btn btn-link nav-user dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <?= esc(session('display_name')) ?></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-item-text small text-body-secondary">@<?= esc(session('username')) ?></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item<?= $path === '/password' ? ' active' : '' ?>" href="<?= base_url('password') ?>"><i class="bi bi-key"></i> Change password</a></li>
                    <li>
                        <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?>
                            <button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
<?php endif ?>

<main class="container py-4">
    <?php foreach (['message' => 'success', 'error' => 'danger'] as $key => $type): ?>
        <?php if (session($key)): ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show" role="alert">
                <?= esc(session($key)) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif ?>
    <?php endforeach ?>
    <?php if (session('errors')): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach (session('errors') as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>

    <?= $this->renderSection('content') ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
