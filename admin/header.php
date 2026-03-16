<?php

require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$currentAdminFile = basename($_SERVER['PHP_SELF']);
$pageTitle = isset($pageTitle) ? e($pageTitle) . ' — Админ' : 'VoidLog Admin';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <a href="../index.php" class="site-logo">Void<span>Log</span></a>
        <button class="hamburger" id="hamburger" aria-label="Меню">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" id="main-nav">
            <a href="../index.php">Сайт</a>
            <span class="nav-username">@<?= e($_SESSION['username']) ?></span>
            <a href="../logout.php" class="nav-btn">Выйти</a>
        </nav>
    </div>
</header>

<script>
(function() {
    var btn = document.getElementById('hamburger');
    var nav = document.getElementById('main-nav');
    if (!btn||!nav) return;
    btn.addEventListener('click', function() {
        var open = nav.classList.toggle('open');
        btn.classList.toggle('open', open);
    });
})();
</script>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar-title">Управление</div>
        <nav class="admin-nav">
            <a href="posts.php"
               class="<?= $currentAdminFile === 'posts.php' ? 'active' : '' ?>">
                📝 Посты
            </a>
            <a href="comments.php"
               class="<?= $currentAdminFile === 'comments.php' ? 'active' : '' ?>">
                💬 Комментарии
            </a>
        </nav>
    </aside>

    <main class="admin-main">
