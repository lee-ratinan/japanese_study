<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $this->renderSection("title") ?: "Study" ?> · Benkyō</title>
    <link rel="icon" href="<?= base_url("favicon.svg") ?>" type="image/svg+xml">
    <link rel="icon" href="<?= base_url("favicon.ico") ?>" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="<?= base_url("apple-touch-icon.png") ?>">
    <meta name="theme-color" content="#F4F6F8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible+Next:wght@400;500;700&family=Noto+Serif+JP:wght@500;700&family=Noto+Serif+TC:wght@500;700&family=Noto+Sans+JP:wght@400;500&family=Noto+Sans+TC:wght@400;500&family=Noto+Sans+Thai:wght@400;500&family=Noto+Sans+KR:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?= $this->renderSection('head') ?>
    <link href="<?= base_url("css/study.css") ?>?v=38" rel="stylesheet">
</head>
<body class="<?= trim($this->renderSection('bodyClass')) ?>">
<?php if (session('user_id')):
    $path = '/' . trim(uri_string(), '/');
    $section = match (true) {
        $path === '/'                        => 'home',
        $path === '/words/new'               => 'add',
        str_starts_with($path, '/words')     => 'words',
        str_starts_with($path, '/grammar')   => 'grammar',
        str_starts_with($path, '/quiz')      => 'quiz',
        $path === '/ranks'                   => 'ranks',
        in_array($path, ['/reference', '/kana', '/conjugation', '/hangul', '/zhuyin', '/jyutping', '/thai'], true) => 'ref',
        default                              => '',
    };
    $cur = fn (string $s) => $section === $s ? ' aria-current="page"' : '';
    $name = (string) session('display_name');
?>
<header class="top">
    <div class="top-in">
        <a class="brand" href="<?= base_url('/') ?>"><img src="<?= base_url('favicon.svg') ?>" alt=""><span>Benkyō</span></a>
        <form class="search" action="<?= base_url('search') ?>" method="get" role="search">
            <label class="visually-hidden" for="nav-q">Look up a word</label>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input id="nav-q" type="search" name="q" placeholder="Look up 食べて, taberu or “eat”" value="<?= esc($_GET['q'] ?? '') ?>" autocomplete="off">
            <kbd aria-hidden="true">/</kbd>
        </form>
        <nav class="nav-main" aria-label="Main">
            <a href="<?= base_url('/') ?>"<?= $cur('home') ?>>Home</a>
            <a href="<?= base_url('words') ?>"<?= $cur('words') ?>>My words</a>
            <a href="<?= base_url('grammar') ?>"<?= $cur('grammar') ?>>Grammar</a>
            <a href="<?= base_url('reference') ?>"<?= $cur('ref') ?>>Reference</a>
            <a href="<?= base_url('quiz') ?>"<?= $cur('quiz') ?>>Quiz</a>
            <a href="<?= base_url('ranks') ?>"<?= $cur('ranks') ?>>Ranks</a>
            <a class="btn btn-primary" href="<?= base_url('words/new') ?>"<?= $cur('add') ?>><i class="bi bi-plus-lg" aria-hidden="true"></i> Add word</a>
            <div class="dropdown">
                <button class="avatar dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account: <?= esc($name, 'attr') ?>"><?php if ($pic = avatar_url(session('avatar'))): ?><img src="<?= esc($pic) ?>" alt=""><?php else: ?><?= esc(mb_strtoupper(mb_substr($name, 0, 1))) ?><?php endif ?></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-item-text"><strong><?= esc($name) ?></strong><br><span class="text-quiet small">@<?= esc(session('username')) ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item<?= $path === '/profile' ? ' active' : '' ?>" href="<?= base_url('profile') ?>"><i class="bi bi-person-circle"></i> Profile</a></li>
                    <li><a class="dropdown-item<?= $section === 'ranks' ? ' active' : '' ?>" href="<?= base_url('ranks') ?>"><i class="bi bi-trophy"></i> Ranks</a></li>
                    <li><a class="dropdown-item<?= $section === 'ref' ? ' active' : '' ?>" href="<?= base_url('reference') ?>"><i class="bi bi-grid-3x3"></i> Reference</a></li>
                    <li><a class="dropdown-item<?= $path === '/password' ? ' active' : '' ?>" href="<?= base_url('password') ?>"><i class="bi bi-key"></i> Change password</a></li>
                    <li>
                        <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?>
                            <button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</header>
<?php endif ?>

<main class="page">
    <?php foreach (['message' => 'success', 'error' => 'danger'] as $key => $type): ?>
        <?php if (session($key)): ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show" role="alert">
                <?= esc(session($key)) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif ?>
    <?php endforeach ?>
    <?php if (session('errors')): ?>
        <div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach (session('errors') as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>

    <?= $this->renderSection('content') ?>
</main>

<?php if (session('user_id')): ?>
<nav class="tabs" aria-label="Main">
    <a href="<?= base_url('/') ?>"<?= $cur('home') ?>><i class="bi bi-house<?= $section === 'home' ? '-fill' : '' ?>" aria-hidden="true"></i>Home</a>
    <a href="<?= base_url('words') ?>"<?= $cur('words') ?>><i class="bi bi-journal<?= $section === 'words' ? '-text' : '' ?>" aria-hidden="true"></i>Words</a>
    <a href="<?= base_url('words/new') ?>" class="add" aria-label="Add word"<?= $cur('add') ?>><span><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a>
    <a href="<?= base_url('grammar') ?>"<?= $cur('grammar') ?>><i class="bi bi-text-paragraph" aria-hidden="true"></i>Grammar</a>
    <a href="<?= base_url('quiz') ?>"<?= $cur('quiz') ?>><i class="bi bi-lightning-charge<?= $section === 'quiz' ? '-fill' : '' ?>" aria-hidden="true"></i>Quiz</a>
</nav>
<?php endif ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// "/" jumps to the search box
document.addEventListener('keydown', e => {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.isContentEditable) return;
    const q = document.getElementById('nav-q');
    if (q) { e.preventDefault(); q.focus(); q.select(); }
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
