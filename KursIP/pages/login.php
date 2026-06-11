<?php
/**
 * User Login Page
 */
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Пожалуйста, введите имя пользователя и пароль.';
    } else {
        if (login_user($username, $password)) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'Неверное имя пользователя или пароль.';
        }
    }
}
?>

<main class="container">
    <div class="login-wrap" style="margin: 80px auto;">
        <h1>Войти</h1>
        <p class="subtitle">Добро пожаловать обратно в <?= SITE_TITLE ?></p>
        
        <?php if ($error): ?>
            <div class="error" style="background:rgba(239,68,68,0.1);color:var(--danger);padding:12px;border-radius:var(--radius-sm);margin-bottom:16px;font-size:0.9rem;text-align:center;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=login">
            <div class="form-group">
                <label for="username">Имя пользователя</label>
                <input type="text" id="username" name="username" class="form-control" required autofocus placeholder="Введите ваше имя пользователя">
            </div>
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" class="form-control" required placeholder="Введите ваш пароль">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Войти</button>
        </form>
        
        <p style="text-align:center;margin-top:24px;font-size:0.9rem;color:var(--text-secondary);">
            Нет аккаунта? <a href="index.php?page=register">Зарегистрируйтесь</a>
        </p>
    </div>
</main>
