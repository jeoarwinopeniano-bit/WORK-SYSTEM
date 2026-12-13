<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();
$is_admin = ($user['role'] ?? 'user') === 'admin';

$week_offset = filter_var($_GET['week'] ?? 0, FILTER_VALIDATE_INT);
$week_offset = max(-52, min(52, $week_offset === false ? 0 : $week_offset));
$status_filter = $_GET['status'] ?? 'all';
if (!in_array($status_filter, ['all', 'open', 'done'], true)) {
    $status_filter = 'all';
}

$today = new DateTimeImmutable('today');
$today_key = $today->format('Y-m-d');
$week_start = $today
    ->modify('-' . (int) $today->format('w') . ' days')
    ->modify(($week_offset < 0 ? '' : '+') . $week_offset . ' weeks');
$days = [];
for ($day_number = 0; $day_number < 7; $day_number++) {
    $days[] = $week_start->modify('+' . $day_number . ' days');
}
$week_end = $days[6];
$return_url = url('/tasks/index.php') . '?week=' . $week_offset . '&status=' . rawurlencode($status_filter);

$calendar_users = $is_admin
    ? db()->query('SELECT id, name, email FROM users ORDER BY name')->fetchAll()
    : [['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email']]];
$user_ids = array_map(static fn (array $calendar_user): int => (int) $calendar_user['id'], $calendar_users);
$owner_week_counts = array_fill_keys($user_ids, 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $details = trim($_POST['details'] ?? '');
        $due_date = trim($_POST['due_date'] ?? '');
        $assignee_id = (int) $user['id'];
        $assignee = $user;
        if ($is_admin) {
            $assignee_id = (int) ($_POST['assigned_to'] ?? 0);
            $check_assignee = db()->prepare('SELECT id, name, email FROM users WHERE id = ?');
            $check_assignee->execute([$assignee_id]);
            $assignee = $check_assignee->fetch();
            if (!$assignee) {
                flash('Choose a valid user for this task.');
                redirect($return_url);
            }
        }

        if ($title !== '') {
            $query = db()->prepare('INSERT INTO tasks (user_id, created_by_id, title, details, due_date) VALUES (?, ?, ?, ?, ?)');
            $query->execute([$assignee_id, $user['id'], $title, $details, $due_date !== '' ? $due_date : null]);
            if ($is_admin) {
                add_notification($assignee_id, 'A new task was assigned to you: ' . $title . ($due_date ? ' · Due ' . $due_date : ' · No due date set'));
                try {
                    require_once dirname(__DIR__, 2) . '/app/mail.php';
                    send_task_assignment_email($assignee['email'], $assignee['name'], $title, $details, $due_date ?: null);
                    flash('Task assigned to ' . $assignee['name'] . '. An email with the due date was sent.');
                } catch (Throwable $mail_error) {
                    error_log('Workspace task assignment email failed: ' . $mail_error->getMessage());
                    flash('Task assigned to ' . $assignee['name'] . '. The in-app notification was sent, but the email could not be delivered. Check config/mail.php.');
                }
            } else {
                flash('Your task is on the list.');
            }
        }
    } elseif ($action === 'toggle') {
        $lookup = $is_admin
            ? db()->prepare('SELECT user_id, created_by_id, title, status FROM tasks WHERE id = ?')
            : db()->prepare('SELECT user_id, created_by_id, title, status FROM tasks WHERE id = ? AND user_id = ?');
        $lookup->execute($is_admin ? [$id] : [$id, $user['id']]);
        $current_task = $lookup->fetch();
        $query = $is_admin
            ? db()->prepare("UPDATE tasks SET status = CASE WHEN status = 'done' THEN 'open' ELSE 'done' END WHERE id = ?")
            : db()->prepare("UPDATE tasks SET status = CASE WHEN status = 'done' THEN 'open' ELSE 'done' END WHERE id = ? AND user_id = ?");
        $query->execute($is_admin ? [$id] : [$id, $user['id']]);
        if ($current_task && $current_task['status'] === 'open') {
            if ($is_admin) {
                add_notification((int) $current_task['user_id'], 'Task marked complete by the administrator: ' . $current_task['title'] . '.');
            } elseif (!empty($current_task['created_by_id'])) {
                add_notification((int) $current_task['created_by_id'], 'Task completed: ' . $current_task['title'] . '.');
            }
        }
        flash('Task status updated.');
    } elseif ($action === 'delete') {
        $query = $is_admin
            ? db()->prepare('DELETE FROM tasks WHERE id = ?')
            : db()->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $query->execute($is_admin ? [$id] : [$id, $user['id']]);
        flash('Task removed.');
    }

    redirect($return_url);
}

$sql = 'SELECT t.id, t.user_id, t.title, t.details, t.due_date, t.status, t.created_at, u.name AS owner_name
        FROM tasks AS t INNER JOIN users AS u ON u.id = t.user_id';
$conditions = [];
$parameters = [];
if (!$is_admin) {
    $conditions[] = 't.user_id = ?';
    $parameters[] = $user['id'];
}
if ($status_filter !== 'all') {
    $conditions[] = 't.status = ?';
    $parameters[] = $status_filter;
}
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY t.due_date IS NULL, t.due_date, t.id DESC';
$query = db()->prepare($sql);
$query->execute($parameters);
$tasks = $query->fetchAll();

$tasks_by_user_date = [];
$scheduled_count = 0;
foreach ($tasks as $task) {
    if (!empty($task['due_date'])) {
        $owner_id = (int) $task['user_id'];
        $tasks_by_user_date[$owner_id][$task['due_date']][] = $task;
        if ($task['due_date'] >= $week_start->format('Y-m-d') && $task['due_date'] <= $week_end->format('Y-m-d')) {
            $scheduled_count++;
            $owner_week_counts[$owner_id] = ($owner_week_counts[$owner_id] ?? 0) + 1;
        }
    }
}

$page_title = 'Task Calendar';
$active = 'tasks';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content calendar-content">
  <div class="calendar-page-heading">
    <div>
      <span class="eyebrow"><?= $is_admin ? 'TEAM TASKS, ALL IN ONE VIEW' : 'YOUR WEEK, AT A GLANCE' ?></span>
      <h1>Task Calendar</h1>
      <p class="muted"><?= $is_admin ? 'Assign work and follow your team’s deadlines.' : 'See what’s coming up and keep your work moving.' ?></p>
    </div>
    <details class="task-create">
      <summary class="button button-primary">Create Task <span>+</span></summary>
      <form method="post" class="task-create-panel">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <label>Task name
          <input name="title" required maxlength="180" placeholder="What needs to get done?">
        </label>
        <label>Details
          <textarea name="details" placeholder="Add a few helpful details"></textarea>
        </label>
        <?php if ($is_admin): ?>
          <label>Assign to
            <select name="assigned_to" required>
              <?php foreach ($calendar_users as $calendar_user): ?>
                <option value="<?= (int) $calendar_user['id'] ?>" <?= (int) $calendar_user['id'] === (int) $user['id'] ? 'selected' : '' ?>><?= e($calendar_user['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <label>Task date
          <input type="date" name="due_date">
        </label>
        <button class="button button-primary full" type="submit">Save task <span>→</span></button>
      </form>
    </details>
  </div>

  <section class="calendar-controls" aria-label="Calendar controls">
    <form method="get" class="calendar-filter">
      <input type="hidden" name="week" value="<?= $week_offset ?>">
      <label class="visually-hidden" for="task-status-filter">Filter tasks by status</label>
      <select id="task-status-filter" name="status">
        <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All tasks</option>
        <option value="open" <?= $status_filter === 'open' ? 'selected' : '' ?>>Open tasks</option>
        <option value="done" <?= $status_filter === 'done' ? 'selected' : '' ?>>Completed tasks</option>
      </select>
      <button class="button button-small" type="submit">Apply</button>
    </form>

    <div class="week-navigation" aria-label="Change calendar week">
      <a class="button button-small today-button" href="<?= e(url('/tasks/index.php?week=0&status=' . rawurlencode($status_filter))) ?>">Today</a>
      <div class="week-switcher">
        <a href="<?= e(url('/tasks/index.php?week=' . ($week_offset - 1) . '&status=' . rawurlencode($status_filter))) ?>" aria-label="Previous week">‹ <span>Previous week</span></a>
        <strong><?= e($week_start->format('j M Y')) ?> – <?= e($week_end->format('j M Y')) ?></strong>
        <a href="<?= e(url('/tasks/index.php?week=' . ($week_offset + 1) . '&status=' . rawurlencode($status_filter))) ?>"><span>Next week</span> ›</a>
      </div>
    </div>
  </section>

  <section class="calendar-card" aria-label="Tasks by day this week">
    <div class="calendar-scroll">
      <div class="calendar-grid">
        <div class="calendar-corner"><?= $is_admin ? 'TEAM MEMBER' : 'MY TASKS' ?></div>
        <?php foreach ($days as $day): $day_key = $day->format('Y-m-d'); $is_today = $day_key === $today_key; ?>
          <div class="calendar-day-heading <?= $is_today ? 'is-today' : '' ?>">
            <span><?= e($day->format('l')) ?></span>
            <strong><?= e($day->format('j')) ?></strong>
            <?php if ($is_today): ?><i aria-label="Today"></i><?php endif; ?>
          </div>
        <?php endforeach; ?>

        <?php foreach ($calendar_users as $calendar_user): $owner_id = (int) $calendar_user['id']; ?>
          <div class="calendar-owner">
            <span class="owner-avatar"><?= e(strtoupper(substr($calendar_user['name'], 0, 1))) ?></span>
            <strong><?= e($calendar_user['name']) ?></strong>
            <small><?= (int) ($owner_week_counts[$owner_id] ?? 0) ?> scheduled this week</small>
          </div>
          <?php foreach ($days as $day): $day_key = $day->format('Y-m-d'); ?>
            <div class="calendar-cell <?= $day_key === $today_key ? 'is-today' : '' ?>">
              <?php if (!empty($tasks_by_user_date[$owner_id][$day_key])): ?>
                <?php foreach ($tasks_by_user_date[$owner_id][$day_key] as $task):
                    $is_overdue = $task['status'] !== 'done' && $task['due_date'] < $today_key;
                    $event_label = $task['status'] === 'done' ? 'Completed' : ($is_overdue ? 'Overdue' : ($day_key === $today_key ? 'Due today' : 'Upcoming'));
                ?>
                  <article class="calendar-event <?= $task['status'] === 'done' ? 'is-done' : '' ?> <?= $is_overdue ? 'is-overdue' : '' ?>">
                    <span><?= e($event_label) ?></span>
                    <strong><?= e($task['title']) ?></strong>
                  </article>
                <?php endforeach; ?>
              <?php else: ?>
                <span class="calendar-empty" aria-hidden="true">—</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="calendar-note"><span>✦</span> <?= $scheduled_count ? 'A little progress adds up.' : 'No tasks are scheduled for this week yet.' ?></div>
  </section>

  <section class="task-list-card">
    <div class="task-list-heading">
      <div>
        <span class="eyebrow"><?= $is_admin ? 'TEAM WORKLOAD' : 'YOUR WORKLOAD' ?></span>
        <h2>Task list</h2>
      </div>
      <span class="task-total"><?= count($tasks) ?> <?= count($tasks) === 1 ? 'task' : 'tasks' ?></span>
    </div>

    <?php if (!$tasks): ?>
      <div class="task-list-empty">
        <span>✓</span>
        <strong>No tasks here yet</strong>
        <p>Create a task or choose another status filter.</p>
      </div>
    <?php else: ?>
      <div class="task-table-scroll">
        <table class="calendar-task-table">
          <thead>
            <tr>
              <th scope="col"><span class="visually-hidden">Complete</span></th>
              <th scope="col">Task</th>
              <th scope="col">Status</th>
              <?php if ($is_admin): ?><th scope="col">Assigned to</th><?php endif; ?>
              <th scope="col">Task date</th>
              <th scope="col">Created</th>
              <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tasks as $task):
                $is_overdue = $task['status'] !== 'done' && !empty($task['due_date']) && $task['due_date'] < $today_key;
                $status_label = $task['status'] === 'done' ? 'Completed' : ($is_overdue ? 'Overdue' : 'Open');
            ?>
              <tr>
                <td>
                  <form method="post" class="task-toggle-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                    <button class="task-checkbox <?= $task['status'] === 'done' ? 'is-checked' : '' ?>" type="submit" aria-label="Mark <?= e($task['title']) ?> <?= $task['status'] === 'done' ? 'open' : 'complete' ?>">
                      <?= $task['status'] === 'done' ? '✓' : '' ?>
                    </button>
                  </form>
                </td>
                <td class="task-name-cell">
                  <strong><?= e($task['title']) ?></strong>
                  <?php if ($task['details']): ?><small><?= e($task['details']) ?></small><?php endif; ?>
                </td>
                <td><span class="calendar-status <?= $task['status'] === 'done' ? 'is-done' : '' ?> <?= $is_overdue ? 'is-overdue' : '' ?>"><?= e($status_label) ?></span></td>
                <?php if ($is_admin): ?><td><span class="task-owner-cell"><span class="owner-avatar owner-avatar-small"><?= e(strtoupper(substr($task['owner_name'], 0, 1))) ?></span><?= e($task['owner_name']) ?></span></td><?php endif; ?>
                <td><?= $task['due_date'] ? e((new DateTimeImmutable($task['due_date']))->format('j M Y')) : '<span class="muted">Not set</span>' ?></td>
                <td><?= e((new DateTimeImmutable($task['created_at']))->format('j M Y')) ?></td>
                <td>
                  <form method="post" data-confirm="Remove this task?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                    <button class="task-delete" type="submit" aria-label="Delete <?= e($task['title']) ?>">•••</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
