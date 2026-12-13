<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $query = db()->prepare('UPDATE notifications SET read_at = CURRENT_TIMESTAMP WHERE user_id = ?');
    $query->execute([$user['id']]);
    flash('Notifications marked as read.');
    redirect(url('/notifications/index.php'));
}

$query = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC');
$query->execute([$user['id']]);
$items = $query->fetchAll();
$page_title = 'Notifications';
$active = 'notifications';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content">
  <div class="page-heading">
    <div>
      <span class="eyebrow">A LITTLE NUDGE</span>
      <h1>Notifications</h1>
      <p class="muted">Your recent workspace activity.</p>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <button class="button button-small" type="submit">Mark all read</button>
    </form>
  </div>

  <section class="section-card">
    <?php if (!$items): ?>
      <div class="empty-box"><strong>You’re all caught up.</strong>Updates about your work will appear here.</div>
    <?php else: ?>
      <?php foreach ($items as $item): ?>
        <article class="announcement">
          <h3><?= e($item['message']) ?></h3>
          <small><?= e(substr($item['created_at'], 0, 16)) ?> · <?= $item['read_at'] ? 'Read' : 'New' ?></small>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
<?php $user = $user; require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
