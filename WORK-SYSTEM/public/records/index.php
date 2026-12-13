<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();

$sql = "SELECT title, category AS meta, created_at, 'Work form' AS kind
        FROM work_forms WHERE user_id = ?
        UNION ALL
        SELECT title, status AS meta, created_at, 'Task' AS kind
        FROM tasks WHERE user_id = ?
        ORDER BY created_at DESC";
$query = db()->prepare($sql);
$query->execute([$user['id'], $user['id']]);
$items = $query->fetchAll();

$page_title = 'Records';
$active = 'records';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content">
  <div class="page-heading">
    <div>
      <span class="eyebrow">YOUR WORK HISTORY</span>
      <h1>Records</h1>
      <p class="muted">A simple timeline of your tasks and work forms.</p>
    </div>
  </div>

  <section class="section-card">
    <?php if (!$items): ?>
      <div class="empty-box"><strong>Your activity will show up here.</strong>Create tasks and work forms to start building your record.</div>
    <?php else: ?>
      <table class="data-table">
        <thead><tr><th>Record</th><th>Type</th><th>Status / category</th><th>Created</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><strong><?= e($item['title']) ?></strong></td>
            <td><?= e($item['kind']) ?></td>
            <td><?= e(ucfirst((string) $item['meta'])) ?></td>
            <td><?= e(substr($item['created_at'], 0, 10)) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>
<?php $user = $user; require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
