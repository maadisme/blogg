<?php
require_once 'config/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error    = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $oldEmail = $email;

    if (empty($email) || empty($password)) {
        $error = 'Заполните все поля.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id, username, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: admin/posts.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $error = 'Неверный email или пароль.';
        }
    }
}

$pageTitle = 'Вход';
include 'includes/header.php';
?>

<main class="auth-page">
    <div class="auth-card">
        <h1>Добро пожаловать</h1>
        <p class="subtitle">Войдите, чтобы читать и комментировать</p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                ⚠ <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($oldEmail) ?>"
                    placeholder="ivan@example.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full">
                Войти
            </button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;font-size:0.9rem;color:var(--clr-ink-muted);">
            Нет аккаунта?
            <a href="register.php">Зарегистрироваться</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
