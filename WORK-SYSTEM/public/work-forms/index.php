<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        if ($title !== '') {
            $query = db()->prepare('INSERT INTO work_forms (user_id, title, category, details) VALUES (?, ?, ?, ?)');
            $query->execute([$user['id'], $title, trim($_POST['category'] ?? 'General'), trim($_POST['details'] ?? '')]);
            add_notification((int) $user['id'], 'Work form created: ' . $title);
            flash('Work form saved.');
        }
    } elseif ($action === 'delete') {
        $query = db()->prepare('DELETE FROM work_forms WHERE id = ? AND user_id = ?');
        $query->execute([$id, $user['id']]);
        flash('Work form deleted.');
    }
    redirect(url('/work-forms/index.php'));
}

$query = db()->prepare('SELECT * FROM work_forms WHERE user_id = ? ORDER BY id DESC');
$query->execute([$user['id']]);
$forms = $query->fetchAll();
$page_title = 'Work forms';
$active = 'forms';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content">
  <div class="page-heading">
    <div>
      <span class="eyebrow">KEEP DETAILS TOGETHER</span>
      <h1>Work forms</h1>
      <p class="muted">Create and organize the forms you use for work.</p>
    </div>
  </div>

  <div class="dashboard-grid">
    <section class="section-card form-card">
      <div class="section-toolbar"><h2>New work form</h2></div>
      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <label>Form title<input name="title" required maxlength="180" placeholder="e.g. Weekly status update"></label>
        <label>Category<input name="category" maxlength="80" placeholder="Operations, HR, Project…"></label>
        <label>Notes<textarea name="details" placeholder="Add the information this form should capture."></textarea></label>
        <button class="button button-primary" type="submit">Save work form <span>→</span></button>
      </form>
    </section>

    <section class="section-card">
      <div class="section-toolbar">
        <h2>Your forms</h2>
        <span class="muted"><?= count($forms) ?> total</span>
      </div>
      <?php if (!$forms): ?>
        <div class="empty-box"><strong>Your forms will live here.</strong>Create one to keep the details handy.</div>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Title</th><th>Category</th><th>Created</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($forms as $form): ?>
            <tr>
              <td><strong><?= e($form['title']) ?></strong><br><span><?= e($form['details']) ?></span></td>
              <td><?= e($form['category']) ?></td>
              <td><?= e(substr($form['created_at'], 0, 10)) ?></td>
              <td>
                <form method="post" data-confirm="Delete this work form?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                  <button class="icon-button" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php $user = $user; require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
