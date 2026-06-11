<?php
/**
 * Admin Panel — Login, List Posts, Create/Edit/Delete, Settings
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle login
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    if (login_user('admin', $pw) && is_admin()) {
        header('Location: index.php?page=admin');
        exit;
    } else {
        $error = 'Неверный пароль или недостаточно прав. Пожалуйста, попробуйте снова.';
    }
}

// Handle logout
if ($action === 'logout') {
    unset($_SESSION['is_admin']);
    header('Location: index.php');
    exit;
}

// Show login form if not authenticated
if (!is_admin()) {
    ?>
    <!DOCTYPE html>
    <html lang="ru" data-theme="dark">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Вход в панель администратора — <?= SITE_TITLE ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    </head>
    <body>
        <div class="login-wrap">
            <h1>✦ Админ</h1>
            <p class="subtitle">Введите пароль для продолжения</p>
            <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
            <form method="POST" action="index.php?page=admin&action=login">
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" class="form-control" required autofocus placeholder="Введите пароль администратора">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Войти</button>
            </form>
            <p style="text-align:center;margin-top:24px;"><a href="index.php" style="color:var(--text-muted);font-size:0.85rem;">← Вернуться в блог</a></p>
        </div>
        <script>
            const s=localStorage.getItem('theme');
            if(s)document.documentElement.setAttribute('data-theme',s);
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'settings_update') {
    $social_github = trim($_POST['social_github'] ?? '');
    $social_twitter = trim($_POST['social_twitter'] ?? '');
    $social_linkedin = trim($_POST['social_linkedin'] ?? '');
    
    set_setting('social_github', $social_github);
    set_setting('social_twitter', $social_twitter);
    set_setting('social_linkedin', $social_linkedin);

    if (!empty($_FILES['about_photo']) && $_FILES['about_photo']['error'] === UPLOAD_ERR_OK) {
        $uploaded = handle_upload($_FILES['about_photo']);
        if ($uploaded) set_setting('about_photo', $uploaded);
    }
    
    header('Location: index.php?page=admin&action=settings&success=settings_saved');
    exit;
}

// Handle post creation/editing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $oldSlug = $_POST['old_slug'] ?? null;
    $post = [
        'title'    => trim($_POST['title'] ?? ''),
        'content'  => $_POST['content'] ?? '',
        'category' => trim($_POST['category'] ?? ''),
        'tags'     => trim($_POST['tags'] ?? ''),
        'date'     => $_POST['date'] ?? date('Y-m-d'),
        'image'    => $_POST['existing_image'] ?? '',
    ];

    // Handle image upload
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploaded = handle_upload($_FILES['image']);
        if ($uploaded) $post['image'] = $uploaded;
    }

    if (empty($post['title'])) {
        $error = 'Требуется заголовок.';
    } else {
        if (save_post($post, $oldSlug)) {
            header('Location: index.php?page=admin&success=saved');
            exit;
        } else {
            $error = 'Не удалось сохранить пост.';
        }
    }
}

// Handle deletion
if ($action === 'delete' && isset($_GET['slug'])) {
    delete_post($_GET['slug']);
    header('Location: index.php?page=admin&success=deleted');
    exit;
}

// Success messages
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') $success = 'Пост успешно удален.';
    if ($_GET['success'] === 'saved') $success = 'Пост успешно сохранен.';
    if ($_GET['success'] === 'settings_saved') $success = 'Настройки успешно сохранены.';
}

// Load data for edit
$editPost = null;
if ($action === 'edit' && isset($_GET['slug'])) {
    $editPost = get_post_by_slug($_GET['slug']);
    if (!$editPost) { $action = 'list'; $error = 'Пост не найден.'; }
}

$allPosts = get_all_posts();
?>
<!DOCTYPE html>
<html lang="ru" data-theme="dark">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ — <?= SITE_TITLE ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="admin-layout">
    <header class="admin-header">
        <div class="container">
            <h1><a href="index.php?page=admin" style="color:var(--text);text-decoration:none;">✦ <?= SITE_TITLE ?> Админ</a></h1>
            <div class="admin-actions">
                <a href="index.php" class="btn btn-secondary btn-sm">Посмотреть блог</a>
                <a href="index.php?page=admin&action=create" class="btn btn-primary btn-sm">+ Новый пост</a>
                <a href="index.php?page=admin&action=settings" class="btn btn-secondary btn-sm">Настройки</a>
                <a href="index.php?page=admin&action=logout" class="btn btn-secondary btn-sm">Выйти</a>
            </div>
        </div>
    </header>

    <div class="admin-content container">
        <?php if ($error): ?><div style="background:rgba(239,68,68,0.1);color:var(--danger);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:20px;"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div style="background:rgba(34,197,94,0.1);color:var(--success);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:20px;"><?= $success ?></div><?php endif; ?>

        <?php if ($action === 'create' || $action === 'edit'): ?>
        <!-- CREATE / EDIT FORM -->
        <h2 style="margin-bottom:24px;"><?= $action === 'edit' ? 'Редактировать пост' : 'Создать новый пост' ?></h2>
        <form method="POST" enctype="multipart/form-data" action="index.php?page=admin&action=<?= $action ?>" style="max-width:720px;">
            <?php if ($editPost): ?>
                <input type="hidden" name="old_slug" value="<?= htmlspecialchars($editPost['slug'] ?? '') ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="title">Заголовок</label>
                <input type="text" id="title" name="title" class="form-control" required
                       value="<?= htmlspecialchars($editPost['title'] ?? '') ?>" placeholder="Введите заголовок поста">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label for="category">Категория</label>
                    <input type="text" id="category" name="category" class="form-control"
                           value="<?= htmlspecialchars($editPost['category'] ?? '') ?>" placeholder="например, Технологии">
                </div>
                <div class="form-group">
                    <label for="date">Дата</label>
                    <input type="date" id="date" name="date" class="form-control"
                           value="<?= htmlspecialchars($editPost['date'] ?? date('Y-m-d')) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="tags">Теги (через запятую)</label>
                <input type="text" id="tags" name="tags" class="form-control"
                       value="<?= htmlspecialchars($editPost['tags'] ?? '') ?>" placeholder="php, web, design">
            </div>

            <div class="form-group">
                <label for="image">Обложка (Изображение)</label>
                <?php if (!empty($editPost['image'])): ?>
                    <div style="margin-bottom:8px;">
                        <img src="<?= htmlspecialchars($editPost['image']) ?>" alt="" style="max-height:120px;border-radius:var(--radius-sm);">
                        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editPost['image']) ?>">
                    </div>
                <?php endif; ?>
                <input type="file" id="image" name="image" class="form-control" accept="image/*">
            </div>

            <div class="form-group">
                <label for="content">Содержимое (поддерживает базовый Markdown)</label>
                <textarea id="content" name="content" class="form-control" placeholder="Напишите содержимое вашего поста здесь..."><?= htmlspecialchars($editPost['content'] ?? '') ?></textarea>
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Обновить пост' : 'Опубликовать пост' ?></button>
                <a href="index.php?page=admin" class="btn btn-secondary">Отмена</a>
            </div>
        </form>

        <?php elseif ($action === 'settings'): ?>
        <!-- SETTINGS FORM -->
        <h2 style="margin-bottom:24px;">Настройки сайта</h2>
        <form method="POST" enctype="multipart/form-data" action="index.php?page=admin&action=settings_update" style="max-width:720px;">
            <div class="form-group">
                <label for="social_github">URL-адрес GitHub</label>
                <input type="url" id="social_github" name="social_github" class="form-control"
                       value="<?= htmlspecialchars(get_setting('social_github', '')) ?>" placeholder="https://github.com/username">
            </div>

            <div class="form-group">
                <label for="social_twitter">URL-адрес Twitter</label>
                <input type="url" id="social_twitter" name="social_twitter" class="form-control"
                       value="<?= htmlspecialchars(get_setting('social_twitter', '')) ?>" placeholder="https://twitter.com/username">
            </div>

            <div class="form-group">
                <label for="social_linkedin">URL-адрес LinkedIn</label>
                <input type="url" id="social_linkedin" name="social_linkedin" class="form-control"
                       value="<?= htmlspecialchars(get_setting('social_linkedin', '')) ?>" placeholder="https://linkedin.com/in/username">
            </div>

            <div class="form-group">
                <label for="about_photo">Фото для страницы "Обо мне"</label>
                <?php 
                $current_photo = get_setting('about_photo', 'uploads/avatar.webp');
                if ($current_photo): 
                ?>
                    <div style="margin-bottom:8px;">
                        <img src="<?= htmlspecialchars($current_photo) ?>" alt="" style="max-height:120px;border-radius:var(--radius-sm);">
                    </div>
                <?php endif; ?>
                <input type="file" id="about_photo" name="about_photo" class="form-control" accept="image/*">
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px;">Оставьте пустым, чтобы сохранить текущее изображение.</p>
            </div>

            <div style="display:flex;gap:12px;">
                <button type="submit" class="btn btn-primary">Сохранить настройки</button>
                <a href="index.php?page=admin" class="btn btn-secondary">Отмена</a>
            </div>
        </form>

        <?php else: ?>
        <!-- POST LIST -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <h2>Все посты (<?= count($allPosts) ?>)</h2>
        </div>

        <?php if (empty($allPosts)): ?>
            <div class="no-posts-msg" style="padding:40px;">
                <p>Пока нет постов. Нажмите <strong>"+ Новый пост"</strong>, чтобы начать!</p>
            </div>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>Заголовок</th><th>Категория</th><th>Дата</th><th>Действия</th></tr></thead>
                <tbody>
                <?php foreach ($allPosts as $p): ?>
                    <tr>
                        <td><a href="index.php?page=post&slug=<?= urlencode($p['slug']) ?>" style="font-weight:500;"><?= htmlspecialchars($p['title']) ?></a></td>
                        <td><?= htmlspecialchars($p['category'] ?? '—') ?></td>
                        <td><?= format_date($p['date'] ?? '') ?></td>
                        <td>
                            <div class="actions">
                                <a href="index.php?page=admin&action=edit&slug=<?= urlencode($p['slug']) ?>" class="btn btn-secondary btn-sm">Редактировать</a>
                                <a href="index.php?page=admin&action=delete&slug=<?= urlencode($p['slug']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Удалить этот пост?')">Удалить</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<script>
    const s=localStorage.getItem('theme');
    if(s)document.documentElement.setAttribute('data-theme',s);
</script>
</body>
</html>
