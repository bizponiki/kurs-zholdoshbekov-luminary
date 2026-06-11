<!DOCTYPE html>
<html lang="ru" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? SITE_TITLE ?></title>
    <meta name="description" content="<?= SITE_DESCRIPTION ?>">
    <meta name="author" content="<?= SITE_AUTHOR ?>">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
    <nav class="navbar" id="navbar">
        <div class="navbar-inner container">
            <a href="index.php" class="logo" id="logo">
                <span class="logo-icon">✦</span>
                <span class="logo-text"><?= SITE_TITLE ?></span>
            </a>

            <div class="nav-links" id="nav-links">
				
				<form action="index.php" method="GET" class="nav-search-form">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" placeholder="Поиск..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </form>
				
                <a href="index.php" class="nav-link <?= ($page ?? '') === 'home' ? 'active' : '' ?>">Главная</a>
                <a href="index.php?page=about" class="nav-link <?= ($page ?? '') === 'about' ? 'active' : '' ?>">Обо мне</a>
                
                <?php if (is_admin()): ?>
                    <a href="index.php?page=admin" class="nav-link <?= ($page ?? '') === 'admin' ? 'active' : '' ?>">Админ</a>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                    <span class="nav-link" style="color:var(--text-muted); cursor:default;">Привет, <?= htmlspecialchars($_SESSION['user']) ?></span>
                    <a href="index.php?page=logout" class="nav-link">Выйти</a>
                <?php else: ?>
                    <a href="index.php?page=login" class="nav-link <?= ($page ?? '') === 'login' ? 'active' : '' ?>">Войти</a>
                    <a href="index.php?page=register" class="nav-link <?= ($page ?? '') === 'register' ? 'active' : '' ?>" style="font-weight:600; color:var(--primary);">Регистрация</a>
                <?php endif; ?>
            </div>

            <div class="nav-actions">
                <button class="theme-toggle" id="theme-toggle" aria-label="Toggle theme">
                    <svg class="icon-sun" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg class="icon-moon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>
                <button class="hamburger" id="hamburger" aria-label="Toggle menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </nav>

    <div class="page-content">
