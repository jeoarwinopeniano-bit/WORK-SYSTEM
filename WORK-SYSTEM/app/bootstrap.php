<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once dirname(__DIR__) . '/config/database.php';

function base_path(): string
{
    $configured_path = getenv('APP_BASE_PATH');
    if ($configured_path !== false) {
        return rtrim($configured_path, '/');
    }

    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $route_suffixes = [
        '/auth/login.php',
        '/auth/register.php',
        '/auth/logout.php',
        '/auth/verify.php',
        '/auth/email-verification.php',
        '/dashboard/index.php',
        '/tasks/index.php',
        '/work-forms/index.php',
        '/announcements/index.php',
        '/notifications/index.php',
        '/notifications/poll.php',
        '/records/index.php',
        '/profile/index.php',
        '/index.php',
        '/router.php',
    ];

    foreach ($route_suffixes as $suffix) {
        if (str_ends_with($script_name, $suffix)) {
            return rtrim(substr($script_name, 0, -strlen($suffix)), '/');
        }
    }

    return '';
}

function url(string $path = '/'): string
{
    $normalized_path = str_starts_with($path, '/') ? $path : '/' . $path;
    return base_path() . $normalized_path;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $query = db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
    $query->execute([$_SESSION['user_id']]);
    $user = $query->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function require_login(): void
{
    $user = current_user();
    if (!$user) {
        flash('Please sign in to continue.');
        redirect(url('/auth/login.php'));
    }

    notify_overdue_tasks($user);
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function verify_csrf(): void
{
    $session_token = $_SESSION['csrf'] ?? '';
    $submitted_token = $_POST['csrf'] ?? '';

    if (!hash_equals($session_token, $submitted_token)) {
        http_response_code(400);
        exit('Invalid form token. Refresh and try again.');
    }
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function add_notification(int $user_id, string $message): void
{
    $query = db()->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $query->execute([$user_id, $message]);
}

function notify_overdue_tasks(array $user): void
{
    $query = db()->prepare("SELECT id, title, due_date FROM tasks
        WHERE user_id = ? AND status = 'open' AND due_date < CURDATE() AND overdue_notified_at IS NULL");
    $query->execute([$user['id']]);
    $overdue_tasks = $query->fetchAll();
    if (!$overdue_tasks) {
        return;
    }

    $insert = db()->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $mark = db()->prepare('UPDATE tasks SET overdue_notified_at = UTC_TIMESTAMP() WHERE id = ? AND overdue_notified_at IS NULL');
    foreach ($overdue_tasks as $task) {
        $insert->execute([$user['id'], 'Task overdue: ' . $task['title'] . ' (due ' . $task['due_date'] . ').']);
        $mark->execute([$task['id']]);
    }
}
