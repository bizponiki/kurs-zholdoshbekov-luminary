<?php
require_once __DIR__ . '/config.php';

echo "Starting migration...\n";

// 1. Connect and create database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created or exists.\n";
} catch (PDOException $e) {
    die("DB Creation Error: " . $e->getMessage() . "\n");
}

// 2. Connect to the new database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection Error: " . $e->getMessage() . "\n");
}

// 3. Create tables
$sql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) DEFAULT 0,
    registered_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(191) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT,
    category VARCHAR(100),
    tags VARCHAR(255),
    image VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS post_likes (
    post_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    PRIMARY KEY (post_id, username),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);
";

$pdo->exec($sql);
echo "Tables created.\n";

// 4. Insert Admin user if not exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
$stmt->execute();
if (!$stmt->fetch()) {
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_admin, registered_at) VALUES ('admin', 'admin@example.com', ?, 1, NOW())");
    $stmt->execute([ADMIN_PASSWORD_HASH]);
    echo "Admin user inserted.\n";
}

// 5. Migrate Users
if (is_dir(USERS_PATH)) {
    foreach (glob(USERS_PATH . '/*.json') as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$data['username']]);
            if (!$stmt->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, registered_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $data['username'],
                    $data['email'],
                    $data['password_hash'],
                    $data['registered_at'] ?? date('Y-m-d H:i:s')
                ]);
                echo "Migrated user: {$data['username']}\n";
            }
        }
    }
}

// 6. Migrate Posts, Comments, Likes
if (is_dir(POSTS_PATH)) {
    foreach (glob(POSTS_PATH . '/*.json') as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data) {
            // Insert Post
            $stmt = $pdo->prepare("SELECT id FROM posts WHERE slug = ?");
            $stmt->execute([$data['slug']]);
            $postRecord = $stmt->fetch();
            
            if (!$postRecord) {
                $stmt = $pdo->prepare("INSERT INTO posts (slug, title, content, category, tags, image, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $date = $data['date'] ?? date('Y-m-d H:i:s');
                if (strlen($date) == 10) $date .= ' 00:00:00';
                
                $stmt->execute([
                    $data['slug'],
                    $data['title'],
                    $data['content'] ?? '',
                    $data['category'] ?? '',
                    $data['tags'] ?? '',
                    $data['image'] ?? '',
                    $date
                ]);
                $postId = $pdo->lastInsertId();
                echo "Migrated post: {$data['slug']}\n";
            } else {
                $postId = $postRecord['id'];
            }

            // Insert Comments
            if (!empty($data['comments']) && is_array($data['comments'])) {
                $stmt = $pdo->prepare("INSERT INTO comments (post_id, username, content, created_at) VALUES (?, ?, ?, ?)");
                foreach ($data['comments'] as $c) {
                    $check = $pdo->prepare("SELECT id FROM comments WHERE post_id = ? AND username = ? AND created_at = ?");
                    $check->execute([$postId, $c['user'], $c['date']]);
                    if (!$check->fetch()) {
                        $stmt->execute([$postId, $c['user'], $c['content'], $c['date']]);
                    }
                }
            }

            // Insert Likes
            if (!empty($data['likes']) && is_array($data['likes'])) {
                $stmt = $pdo->prepare("INSERT IGNORE INTO post_likes (post_id, username) VALUES (?, ?)");
                foreach ($data['likes'] as $username) {
                    $stmt->execute([$postId, $username]);
                }
            }
        }
    }
}

echo "Migration completed successfully!\n";
