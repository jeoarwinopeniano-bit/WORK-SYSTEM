<?php $user = current_user(); ?>
<?php
$unread_notifications = 0;
if ($user) {
    $unread_query = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $unread_query->execute([$user['id']]);
    $unread_notifications = (int) $unread_query->fetchColumn();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f8f5">
  <title><?= e($page_title ?? 'Workspace') ?> · Workspace</title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css?v=9')) ?>">
</head>
<body class="<?= $user ? 'app-page' : 'public-page' ?>">
<header class="topbar">
  <a class="brand" href="<?= e(url('/')) ?>">
    <span class="brand-mark">W</span>
    <span>work<span>space</span></span>
  </a>
  <?php if ($user): ?>
    <div class="topbar-right">
      <span class="topbar-greeting">A good day to make progress</span>
      <a class="notification-bell" href="<?= e(url('/notifications/index.php')) ?>" data-poll-url="<?= e(url('/notifications/poll.php')) ?>" aria-label="Notifications<?= $unread_notifications ? ', ' . $unread_notifications . ' unread' : '' ?>" title="Notifications">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
        <?php if ($unread_notifications > 0): ?><span class="notification-count"><?= $unread_notifications > 99 ? '99+' : $unread_notifications ?></span><?php endif; ?>
      </a>
      <a class="user-chip" href="<?= e(url('/profile/index.php')) ?>">
        <span class="user-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
        <?= e($user['name']) ?>
        <?php if (($user['role'] ?? 'user') === 'admin'): ?><span class="role-badge">Admin</span><?php endif; ?>
      </a>
    </div>
  <?php else: ?>
    <nav class="public-nav">
      <a href="<?= e(url('/auth/login.php')) ?>">Sign in</a>
      <a class="button button-small" href="<?= e(url('/auth/register.php')) ?>">
        Get started <span>→</span>
      </a>
    </nav>
  <?php endif; ?>
</header>

<?php if ($message = take_flash()): ?>
  <div class="flash-message"><?= e($message) ?></div>
<?php endif; ?>
