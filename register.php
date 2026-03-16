<?php

require_once 'config/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors  = [];
$success = '';
$old     = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm']       ?? '';

    $old = ['username' => $username, 'email' => $email];

    if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $errors[] = 'Имя пользователя: от 3 до 50 символов.';
    }
    if (!preg_match('/^[a-zA-Zа-яёА-ЯЁ0-9_\-]+$/u', $username)) {
        $errors[] = 'Имя пользователя: только буквы, цифры, _ и -.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Введите корректный email.';
    }
    if (mb_strlen($password) < 6) {
        $errors[] = 'Пароль должен содержать не менее 6 символов.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (empty($errors)) {
        $db = getDB();

        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$email, $username]);

        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким email или именем уже зарегистрирован.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $ins = $db->prepare(
                'INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)'
            );
            $ins->execute([$username, $email, $hash, 'user']);

            $userId = $db->lastInsertId();
            $_SESSION['user_id']  = $userId;
            $_SESSION['username'] = $username;
            $_SESSION['role']     = 'user';

            header('Location: index.php');
            exit;
        }
    }
}

$pageTitle = 'Регистрация';
$bodyClass = 'auth-page-body';
include 'includes/header.php';
?>

<main class="auth-page">
    <div class="auth-card">
        <h1>Регистрация</h1>
        <p class="subtitle">Создайте аккаунт и начните делиться мыслями</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="padding-left:1rem;margin:0;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
            <div class="form-group">
                <label for="username">Имя пользователя</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= e($old['username']) ?>"
                    placeholder="ivan_petrov"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($old['email']) ?>"
                    placeholder="ivan@example.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Пароль <small>(минимум 6 символов)</small></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm">Подтверждение пароля</label>
                <input
                    type="password"
                    id="confirm"
                    name="confirm"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-accent btn-full">
                Создать аккаунт
            </button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;font-size:0.9rem;color:var(--clr-ink-muted);">
            Уже есть аккаунт?
            <a href="login.php">Войти</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
