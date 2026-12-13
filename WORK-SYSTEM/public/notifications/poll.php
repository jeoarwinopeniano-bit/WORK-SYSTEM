<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Sign in required.']);
    exit;
}

notify_overdue_tasks($user);
$query = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
$query->execute([$user['id']]);
echo json_encode(['unread' => (int) $query->fetchColumn()]);
