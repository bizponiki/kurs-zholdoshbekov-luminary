<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$db = get_db();

$db->exec("
    CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NOT NULL
    )
");

$defaults = [
    'social_github'   => '',
    'social_twitter'  => '',
    'social_linkedin' => '',
    'about_photo'     => 'uploads/avatar.webp',
];

foreach ($defaults as $k => $v) {
    $stmt = $db->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    $stmt->execute([$k, $v]);
}

echo "Settings table created and defaults inserted.\n";
