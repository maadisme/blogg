<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

$isAdmin  = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$isLogged = isset($_SESSION['user_id']);
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';

$assetBase = ($currentDir === 'admin') ? '../assets/style.css' : 'assets/style.css';
$rootBase  = ($currentDir === 'admin') ? '../' : '';

$pageTitle = isset($pageTitle) ? e($pageTitle) . ' — VoidLog' : 'VoidLog';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="<?= $assetBase ?>">
</head>
<body class="<?= isset($bodyClass) ? e($bodyClass) : '' ?>">

<header class="site-header">
    <div class="header-inner">
        <a href="<?= $rootBase ?>index.php" class="site-logo">
            Void<span>Log</span>
        </a>

        <button class="hamburger" id="hamburger" aria-label="Меню" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="main-nav" role="navigation">
            <a href="<?= $rootBase ?>index.php"
               class="<?= ($currentFile === 'index.php' && $currentDir !== 'admin') ? 'active' : '' ?>">
                Главная
            </a>

            <?php if ($isLogged): ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= $rootBase ?>admin/posts.php"
                       class="<?= ($currentDir === 'admin') ? 'active' : '' ?>">
                        Панель
                    </a>
                <?php endif; ?>
                <span class="nav-username">@<?= e($username) ?></span>
                <a href="<?= $rootBase ?>logout.php" class="nav-btn">Выйти</a>
            <?php else: ?>
                <a href="<?= $rootBase ?>login.php"
                   class="<?= ($currentFile === 'login.php') ? 'active' : '' ?>">
                    Войти
                </a>
                <a href="<?= $rootBase ?>register.php" class="nav-btn">
                    Регистрация
                </a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<script>
(function() {
    const btn = document.getElementById('hamburger');
    const nav = document.getElementById('main-nav');
    if (!btn || !nav) return;
    btn.addEventListener('click', function() {
        const open = nav.classList.toggle('open');
        btn.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', open);
    });
    nav.querySelectorAll('a').forEach(function(link) {
        link.addEventListener('click', function() {
            nav.classList.remove('open');
            btn.classList.remove('open');
        });
    });
})();
</script>
