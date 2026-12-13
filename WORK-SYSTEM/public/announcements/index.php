<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();
$is_admin = ($user['role'] ?? 'user') === 'admin';
$members = $is_admin ? db()->query('SELECT id, name FROM users ORDER BY name')->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$is_admin) {
        http_response_code(403);
        exit('Only an administrator can post announcements.');
    }
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $recipient_id = (int) ($_POST['recipient_user_id'] ?? 0);
    $recipient_query = db()->prepare('SELECT id FROM users WHERE id = ?');
    $recipient_query->execute([$recipient_id]);
    if ($title !== '' && $body !== '' && $recipient_query->fetchColumn()) {
        $query = db()->prepare('INSERT INTO announcements (user_id, recipient_user_id, title, body) VALUES (?, ?, ?, ?)');
        $query->execute([$user['id'], $recipient_id, $title, $body]);
        add_notification($recipient_id, 'New announcement: ' . $title);
        flash('Announcement sent to the selected team member.');
    } else {
        flash('Choose a team member and enter both an announcement headline and update.');
    }
    redirect(url('/announcements/index.php'));
}

$items_query = db()->prepare('SELECT announcements.*, users.name, recipients.name AS recipient_name
    FROM announcements
    JOIN users ON users.id = announcements.user_id
    LEFT JOIN users AS recipients ON recipients.id = announcements.recipient_user_id
    WHERE announcements.recipient_user_id IS NULL OR announcements.recipient_user_id = ?
    ORDER BY announcements.id DESC');
$items_query->execute([$user['id']]);
$items = $items_query->fetchAll();
$page_title = 'Announcements';
$active = 'announcements';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content">
  <div class="page-heading">
    <div>
      <span class="eyebrow">SHARE WHAT MATTERS</span>
      <h1>Announcements</h1>
      <p class="muted">Workspace updates, gathered in one place.</p>
    </div>
  </div>

  <div class="dashboard-grid">
    <?php if ($is_admin): ?>
    <section class="section-card form-card">
      <div class="section-toolbar"><h2>Share an update</h2></div>
      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Headline<input name="title" required maxlength="180" placeholder="A short, clear headline"></label>
        <label>Update<textarea name="body" required placeholder="What should the team know?"></textarea></label>
        <label>Send to
          <select name="recipient_user_id" required>
            <option value="">Choose a team member</option>
            <?php foreach ($members as $member): ?>
              <option value="<?= (int) $member['id'] ?>"><?= e($member['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="button button-primary" type="submit">Send announcement <span>→</span></button>
      </form>
      <p class="muted">The selected team member will see this update and receive an in-app notification.</p>
    </section>
    <?php else: ?>
      <section class="section-card announcement-note"><span class="eyebrow">TEAM UPDATES</span><h2>Updates for you</h2><p class="muted">Announcements shared by your administrator appear here.</p></section>
    <?php endif; ?>

    <section class="section-card">
      <div class="section-toolbar"><h2>Latest updates</h2></div>
      <?php if (!$items): ?>
        <div class="empty-box"><strong>No announcements yet.</strong>Share the first update with your team.</div>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <article class="announcement">
            <h3><?= e($item['title']) ?></h3>
            <p><?= e($item['body']) ?></p>
            <small>By <?= e($item['name']) ?><?= !empty($item['recipient_name']) ? ' · For ' . e($item['recipient_name']) : '' ?> · <?= e(substr($item['created_at'], 0, 16)) ?></small>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php $user = $user; require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
