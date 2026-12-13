<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();

$query = db()->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status != 'done'");
$query->execute([$user['id']]);
$open_tasks = (int) $query->fetchColumn();

$query = db()->prepare('SELECT COUNT(*) FROM work_forms WHERE user_id = ?');
$query->execute([$user['id']]);
$form_count = (int) $query->fetchColumn();

$query = db()->prepare("SELECT * FROM tasks
    WHERE user_id = ?
    ORDER BY CASE status WHEN 'done' THEN 1 ELSE 0 END, due_date IS NULL, due_date
    LIMIT 5");
$query->execute([$user['id']]);
$tasks = $query->fetchAll();

$announcement_count = (int) db()->query('SELECT COUNT(*) FROM announcements')->fetchColumn();
$page_title = 'Overview';
$active = 'dashboard';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content">
  <div class="page-heading">
    <div>
      <span class="eyebrow">YOUR WORKSPACE</span>
      <h1>Good day, <?= e(explode(' ', $user['name'])[0]) ?><span class="accent">.</span></h1>
      <p class="muted">Here’s a little snapshot of what’s moving.</p>
    </div>
    <a class="button button-primary" href="<?= e(url('/tasks/index.php')) ?>">＋ Add a task</a>
  </div>

  <section class="stats">
    <article class="stat-card">
      <span class="stat-icon mint">◷</span><span class="stat-label">Open tasks</span>
      <strong><?= $open_tasks ?></strong><small>Keep your next step in sight</small>
    </article>
    <article class="stat-card">
      <span class="stat-icon peach">▤</span><span class="stat-label">My work forms</span>
      <strong><?= $form_count ?></strong><small>All your work, neatly gathered</small>
    </article>
    <article class="stat-card">
      <span class="stat-icon lilac">✦</span><span class="stat-label">Team updates</span>
      <strong><?= $announcement_count ?></strong><small>Shared with your workspace</small>
    </article>
  </section>

  <div class="dashboard-grid">
    <section class="panel">
      <div class="panel-heading">
        <div><span class="eyebrow">STAY IN FLOW</span><h2>Your tasks</h2></div>
        <a href="<?= e(url('/tasks/index.php')) ?>" class="subtle-link">See all →</a>
      </div>
      <?php if (!$tasks): ?>
        <div class="empty-state">
          <span>✦</span><b>A clear desk, a fresh start.</b>
          <p>Add a task to keep your next step close.</p>
          <a class="text-link" href="<?= e(url('/tasks/index.php')) ?>">Create your first task →</a>
        </div>
      <?php else: ?>
        <?php foreach ($tasks as $task): ?>
          <div class="task-row">
            <span class="task-check"><?= $task['status'] === 'done' ? '✓' : '' ?></span>
            <div><b><?= e($task['title']) ?></b><small><?= e($task['due_date'] ?: 'No due date') ?></small></div>
            <span class="status-tag"><?= e(ucfirst($task['status'])) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <section class="panel side-panel">
      <span class="eyebrow">A LITTLE INSPIRATION</span>
      <div class="quote-mark">“</div>
      <h2>Progress is made one thoughtful step at a time.</h2>
      <p>Give your work the space it needs to grow.</p>
      <div class="quote-orb"></div>
    </section>
  </div>

  <section class="quick-links">
    <a href="<?= e(url('/work-forms/index.php')) ?>"><span>▤</span><b>Work forms</b><small>Create and find shared forms</small></a>
    <a href="<?= e(url('/announcements/index.php')) ?>"><span>◉</span><b>Announcements</b><small>See what the team is sharing</small></a>
    <a href="<?= e(url('/records/index.php')) ?>"><span>▦</span><b>Records</b><small>Review your activity history</small></a>
  </section>
</main>
<?php $user = $user; require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
