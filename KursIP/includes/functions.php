<?php
/**
 * Helper Functions
 */

/**
 * Generate a URL-safe slug from a string.
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return $text ?: 'untitled';
}

/**
 * Database connection
 */
function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

/**
 * Get a site setting from the database.
 */
function get_setting(string $key, $default = '') {
    $db = get_db();
    try {
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (PDOException $e) {
        // In case the table doesn't exist yet
        return $default;
    }
}

/**
 * Save a site setting to the database.
 */
function set_setting(string $key, string $value): bool {
    $db = get_db();
    try {
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        return $stmt->execute([$key, $value, $value]);
    } catch (PDOException $e) {
        // Try creating the table if it doesn't exist
        $db->exec("CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NOT NULL)");
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        return $stmt->execute([$key, $value, $value]);
    }
}

/**
 * Load all posts, sorted by date descending.
 */
function get_all_posts(): array {
    $db = get_db();
    $stmt = $db->query("SELECT * FROM posts ORDER BY created_at DESC");
    $posts = $stmt->fetchAll();
    
    foreach ($posts as &$post) {
        $post['date'] = $post['created_at'];
    }
    return $posts;
}

/**
 * Load posts with optional search and category filters.
 */
function get_filtered_posts(string $search = '', string $category = ''): array {
    $db = get_db();
    
    $query = "SELECT * FROM posts WHERE 1=1";
    $params = [];
    
    if ($search !== '') {
        $query .= " AND (title LIKE ? OR content LIKE ?)";
        $searchParam = '%' . $search . '%';
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if ($category !== '') {
        $query .= " AND category = ?";
        $params[] = $category;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
    
    foreach ($posts as &$post) {
        $post['date'] = $post['created_at'];
    }
    return $posts;
}

/**
 * Get all unique categories.
 */
function get_all_categories(): array {
    $db = get_db();
    $stmt = $db->query("SELECT DISTINCT category FROM posts WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Get a single post by its slug.
 */
function get_post_by_slug(string $slug): ?array {
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM posts WHERE slug = ?");
    $stmt->execute([$slug]);
    $post = $stmt->fetch();
    
    if (!$post) return null;
    
    $post['date'] = $post['created_at'];

    $stmt = $db->prepare("SELECT username as user, content, created_at as date FROM comments WHERE post_id = ? ORDER BY created_at ASC");
    $stmt->execute([$post['id']]);
    $post['comments'] = $stmt->fetchAll();

    $stmt = $db->prepare("SELECT username FROM post_likes WHERE post_id = ?");
    $stmt->execute([$post['id']]);
    $post['likes'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return $post;
}

/**
 * Save a post to the database.
 */
function save_post(array $post, ?string $oldSlug = null): bool {
    $db = get_db();
    $slug = slugify($post['title']);
    
    $title = $post['title'];
    $content = $post['content'] ?? '';
    $category = $post['category'] ?? '';
    $tags = $post['tags'] ?? '';
    $image = $post['image'] ?? '';
    $date = $post['date'] ?? date('Y-m-d H:i:s');
    if (strlen($date) == 10) $date .= ' 00:00:00';

    if ($oldSlug) {
        $stmt = $db->prepare("UPDATE posts SET slug = ?, title = ?, content = ?, category = ?, tags = ?, image = ?, created_at = ? WHERE slug = ?");
        return $stmt->execute([$slug, $title, $content, $category, $tags, $image, $date, $oldSlug]);
    } else {
        $stmt = $db->prepare("INSERT INTO posts (slug, title, content, category, tags, image, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$slug, $title, $content, $category, $tags, $image, $date]);
    }
}

/**
 * Delete a post by slug.
 */
function delete_post(string $slug): bool {
    $db = get_db();
    $stmt = $db->prepare("DELETE FROM posts WHERE slug = ?");
    return $stmt->execute([$slug]);
}

/**
 * Estimate reading time in minutes.
 */
function reading_time(string $content): int {
    $wordCount = str_word_count(strip_tags($content));
    $minutes = max(1, (int) ceil($wordCount / 200));
    return $minutes;
}

/**
 * Format a date string nicely.
 */
function format_date(string $date): string {
    $timestamp = strtotime($date);
    $months = [
        1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
        5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
        9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря'
    ];
    $month = $months[(int)date('n', $timestamp)];
    return date('j', $timestamp) . ' ' . $month . ' ' . date('Y', $timestamp);
}

/**
 * Truncate text to a given length.
 */
function excerpt(string $text, int $length = 150): string {
    $text = strip_tags($text);
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . '…';
}

/**
 * Convert basic markdown-like content to HTML.
 * Supports: headers, bold, italic, links, images, lists, blockquotes, code blocks, paragraphs.
 */
function render_content(string $text): string {
    // Escape HTML
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    // Code blocks (```)
    $text = preg_replace('/```(.*?)```/s', '<pre><code>$1</code></pre>', $text);

    // Inline code
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);

    // Headers
    $text = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $text);
    $text = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $text);
    $text = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $text);

    // Bold and italic
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
    $text = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $text);

    // Links
    $text = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $text);

    // Images
    $text = preg_replace('/!\[([^\]]*)\]\(([^)]+)\)/', '<figure><img src="$2" alt="$1" loading="lazy"><figcaption>$1</figcaption></figure>', $text);

    // Blockquotes
    $text = preg_replace('/^&gt; (.+)$/m', '<blockquote>$1</blockquote>', $text);

    // Unordered lists
    $text = preg_replace('/^- (.+)$/m', '<li>$1</li>', $text);
    $text = preg_replace('/(<li>.*<\/li>\n?)+/s', '<ul>$0</ul>', $text);

    // Horizontal rule
    $text = preg_replace('/^---$/m', '<hr>', $text);

    // Paragraphs — wrap remaining lines
    $lines = explode("\n", $text);
    $result = '';
    $inParagraph = false;

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // Skip if it's already a block element
        if (preg_match('/^<(h[1-6]|ul|ol|li|blockquote|pre|figure|hr)/', $trimmed)) {
            if ($inParagraph) {
                $result .= '</p>';
                $inParagraph = false;
            }
            $result .= $trimmed . "\n";
            continue;
        }

        // Close block elements
        if (preg_match('/^<\/(ul|ol|pre|blockquote)>/', $trimmed)) {
            $result .= $trimmed . "\n";
            continue;
        }

        if (empty($trimmed)) {
            if ($inParagraph) {
                $result .= '</p>';
                $inParagraph = false;
            }
            continue;
        }

        if (!$inParagraph) {
            $result .= '<p>';
            $inParagraph = true;
        } else {
            $result .= '<br>';
        }
        $result .= $trimmed;
    }

    if ($inParagraph) {
        $result .= '</p>';
    }

    return $result;
}

/**
 * Handle image upload. Returns the relative URL or null on failure.
 */
function handle_upload(array $file): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (!is_dir(UPLOADS_PATH)) {
        mkdir(UPLOADS_PATH, 0755, true);
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowed)) {
        return null;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_') . '.' . $ext;
    $destination = UPLOADS_PATH . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'uploads/' . $filename;
    }

    return null;
}

/**
 * Check if user is authenticated as admin.
 */
function is_admin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

/**
 * Sanitize input string.
 */
function clean(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * User Authentication Functions
 */

function get_user(string $username): ?array {
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function register_user(string $username, string $email, string $password): bool|string {
    $slug = slugify($username);
    if (empty($slug) || $slug === 'untitled' || $slug === 'admin') {
        return 'Недопустимое или зарезервированное имя пользователя.';
    }

    $db = get_db();
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return 'Имя пользователя уже занято.';
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, registered_at) VALUES (?, ?, ?, NOW())");
    if ($stmt->execute([$username, $email, $hash])) {
        return true;
    }
    return 'Не удалось сохранить пользователя.';
}

function login_user(string $username, string $password): bool {
    $user = get_user($username);
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user'] = $user['username'];
        if ($user['is_admin']) {
            $_SESSION['is_admin'] = true;
        } else {
            unset($_SESSION['is_admin']);
        }
        return true;
    }
    return false;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function get_logged_in_user(): ?array {
    if (is_logged_in()) {
        return get_user($_SESSION['user']);
    }
    return null;
}

function add_comment(string $slug, string $username, string $content): bool {
    $post = get_post_by_slug($slug);
    if (!$post) return false;

    $db = get_db();
    $stmt = $db->prepare("INSERT INTO comments (post_id, username, content, created_at) VALUES (?, ?, ?, NOW())");
    return $stmt->execute([$post['id'], $username, clean($content)]);
}

function toggle_like(string $slug, string $username): bool {
    $post = get_post_by_slug($slug);
    if (!$post) return false;

    $db = get_db();
    $stmt = $db->prepare("SELECT username FROM post_likes WHERE post_id = ? AND username = ?");
    $stmt->execute([$post['id'], $username]);
    
    if ($stmt->fetch()) {
        $stmt = $db->prepare("DELETE FROM post_likes WHERE post_id = ? AND username = ?");
        return $stmt->execute([$post['id'], $username]);
    } else {
        $stmt = $db->prepare("INSERT INTO post_likes (post_id, username) VALUES (?, ?)");
        return $stmt->execute([$post['id'], $username]);
    }
}
