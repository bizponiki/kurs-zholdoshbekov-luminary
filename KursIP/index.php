<?php
/**
 * Front Controller / Router
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// Simple router
$page = $_GET['page'] ?? 'home';

// Serve static files (for PHP built-in server)
$requestUri = $_SERVER['REQUEST_URI'];
$filePath = __DIR__ . parse_url($requestUri, PHP_URL_PATH);
if (
    php_sapi_name() === 'cli-server' &&
    $requestUri !== '/' &&
    is_file($filePath)
) {
    return false;
}

// Route to page
switch ($page) {
    case 'home':
        $pageTitle = SITE_TITLE . ' — ' . SITE_TAGLINE;
        include __DIR__ . '/includes/header.php';
        include __DIR__ . '/pages/home.php';
        include __DIR__ . '/includes/footer.php';
        break;

    case 'post':
        $slug = $_GET['slug'] ?? '';
        $post = get_post_by_slug($slug);
        if (!$post) {
            http_response_code(404);
            $pageTitle = 'Пост не найден — ' . SITE_TITLE;
            include __DIR__ . '/includes/header.php';
            echo '<main class="container"><div class="not-found"><h1>404</h1><p>Пост не найден.</p><a href="index.php" class="btn btn-primary">← Вернуться на главную</a></div></main>';
            include __DIR__ . '/includes/footer.php';
        } else {
            $pageTitle = htmlspecialchars($post['title']) . ' — ' . SITE_TITLE;
            include __DIR__ . '/includes/header.php';
            include __DIR__ . '/pages/post.php';
            include __DIR__ . '/includes/footer.php';
        }
        break;

    case 'about':
        $pageTitle = 'About — ' . SITE_TITLE;
        include __DIR__ . '/includes/header.php';
        include __DIR__ . '/pages/about.php';
        include __DIR__ . '/includes/footer.php';
        break;

    case 'admin':
        $pageTitle = 'Admin — ' . SITE_TITLE;
        include __DIR__ . '/pages/admin.php';
        break;

    case 'login':
        $pageTitle = 'Log In — ' . SITE_TITLE;
        include __DIR__ . '/includes/header.php';
        include __DIR__ . '/pages/login.php';
        include __DIR__ . '/includes/footer.php';
        break;

    case 'register':
        $pageTitle = 'Sign Up — ' . SITE_TITLE;
        include __DIR__ . '/includes/header.php';
        include __DIR__ . '/pages/register.php';
        include __DIR__ . '/includes/footer.php';
        break;

    case 'post_action':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_logged_in()) {
            header('Location: index.php');
            exit;
        }
        $action = $_GET['action'] ?? '';
        $slug = $_GET['slug'] ?? '';
        $username = $_SESSION['user'];

        if ($action === 'like') {
            toggle_like($slug, $username);
        } elseif ($action === 'comment') {
            $content = $_POST['content'] ?? '';
            if (!empty(trim($content))) {
                add_comment($slug, $username, $content);
            }
        }
        
        header('Location: index.php?page=post&slug=' . urlencode($slug) . '#comments');
        exit;

    case 'logout':
        if (isset($_SESSION['user'])) {
            unset($_SESSION['user']);
        }
        if (isset($_SESSION['is_admin'])) {
            unset($_SESSION['is_admin']);
        }
        header('Location: index.php');
        exit;

    default:
        http_response_code(404);
        $pageTitle = 'Страница не найдена — ' . SITE_TITLE;
        include __DIR__ . '/includes/header.php';
        echo '<main class="container"><div class="not-found"><h1>404</h1><p>Страница не найдена.</p><a href="index.php" class="btn btn-primary">← Вернуться на главную</a></div></main>';
        include __DIR__ . '/includes/footer.php';
        break;
}
