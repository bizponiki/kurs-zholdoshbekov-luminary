<?php
/**
 * User Registration Page
 */
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Все поля обязательны для заполнения.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Пожалуйста, введите действительный адрес электронной почты.';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают.';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов.';
    } else {
        $result = register_user($username, $email, $password);
        if ($result === true) {
            $success = 'Аккаунт успешно создан! Теперь вы можете войти.';
        } else {
            $error = $result; // Error message from function (we need to translate these inside functions.php later!)
        }
    }
}
?>

<main class="container">
    <div class="login-wrap" style="margin: 80px auto;">
        <h1>Регистрация</h1>
        <p class="subtitle">Присоединяйтесь к сообществу <?= SITE_TITLE ?></p>
        
        <?php if ($error): ?>
            <div class="error" style="background:rgba(239,68,68,0.1);color:var(--danger);padding:12px;border-radius:var(--radius-sm);margin-bottom:16px;font-size:0.9rem;text-align:center;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div style="background:rgba(34,197,94,0.1);color:var(--success);padding:12px;border-radius:var(--radius-sm);margin-bottom:16px;font-size:0.9rem;text-align:center;">
                <?= htmlspecialchars($success) ?><br><br>
                <a href="index.php?page=login" class="btn btn-primary btn-sm">Перейти ко входу</a>
            </div>
        <?php else: ?>

        <form method="POST" action="index.php?page=register">
            <div class="form-group">
                <label for="username">Имя пользователя</label>
                <input type="text" id="username" name="username" class="form-control" required autofocus placeholder="Придумайте имя пользователя" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="email">Адрес электронной почты</label>
                <input type="email" id="email" name="email" class="form-control" required placeholder="Введите вашу электронную почту" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" class="form-control" required placeholder="Придумайте пароль">
            </div>
            <div class="form-group">
                <label for="confirm_password">Подтвердите пароль</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="Подтвердите ваш пароль">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Создать аккаунт</button>
        </form>
        
        <p style="text-align:center;margin-top:24px;font-size:0.9rem;color:var(--text-secondary);">
            Уже есть аккаунт? <a href="index.php?page=login">Войти</a>
        </p>
        
        <?php endif; ?>
    </div>
</main>
