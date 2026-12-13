<?php
declare(strict_types=1);

function db(): PDO {
    static $connection = null;
    static $roles_ready = false;

    if (!$connection instanceof PDO) {
        // Change these values if your local MySQL setup uses different credentials.
        $host = '127.0.0.1';
        $port = '3306';
        $database = 'work_management';
        $username = 'root';
        $password = '';
        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    if (!$roles_ready) {
        $connection->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('admin', 'user') NOT NULL DEFAULT 'user'");
        $connection->exec('ALTER TABLE tasks ADD COLUMN IF NOT EXISTS created_by_id BIGINT UNSIGNED NULL');
        $connection->exec('ALTER TABLE tasks ADD COLUMN IF NOT EXISTS overdue_notified_at DATETIME NULL DEFAULT NULL');
        $connection->exec('ALTER TABLE announcements ADD COLUMN IF NOT EXISTS recipient_user_id BIGINT UNSIGNED NULL');
        $connection->exec('ALTER TABLE notifications ADD COLUMN IF NOT EXISTS read_at DATETIME NULL DEFAULT NULL');
        $admin_id = $connection->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        if (!$admin_id) {
            $first_user_id = $connection->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
            if ($first_user_id) {
                $promote = $connection->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                $promote->execute([$first_user_id]);
            }
        }
        $roles_ready = true;
    }

    return $connection;
}
