<div class="app-shell">
  <aside class="sidebar">
    <div class="sidebar-label">YOUR WORKSPACE</div>
    <nav class="side-nav" aria-label="Workspace navigation">
      <?php
      $links = [
          ['dashboard', 'Overview', '/dashboard/index.php', '⌂'],
          ['tasks', 'Tasks & calendar', '/tasks/index.php', '◷'],
          ['forms', 'Work forms', '/work-forms/index.php', '▤'],
          ['announcements', 'Announcements', '/announcements/index.php', '◉'],
          ['notifications', 'Notifications', '/notifications/index.php', '♧'],
          ['records', 'Records', '/records/index.php', '▦'],
      ];
      foreach ($links as [$key, $label, $href, $icon]):
      ?>
        <a class="side-link <?= ($active ?? '') === $key ? 'active' : '' ?>"
           href="<?= e(url($href)) ?>">
          <span class="nav-icon"><?= $icon ?></span>
          <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
      <div class="sidebar-tip">
        <span>✦</span>
        <b>Keep your day in flow</b>
        <small>Small steps make meaningful progress.</small>
      </div>
      <form method="post" action="<?= e(url('/auth/logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="logout-link" type="submit"><span>↪</span> Sign out</button>
      </form>
    </div>
  </aside>
  <div class="app-main">
