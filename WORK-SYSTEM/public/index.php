<?php
require dirname(__DIR__) . '/app/bootstrap.php';

if (current_user()) {
    redirect(url('/dashboard/index.php'));
}

$page_title = 'Organize work, beautifully';
require dirname(__DIR__) . '/app/views/header.php';
?>
<main class="landing">
  <section class="hero">
    <div class="hero-copy">
      <span class="eyebrow"><i></i> YOUR TEAM’S NEW HOME</span>
      <h1>Make work feel<br><em>more in flow.</em></h1>
      <p class="lead">A thoughtful space for tasks, forms, schedules, and the updates that keep everyone moving together.</p>
      <div class="hero-actions">
        <a class="button button-primary" href="<?= e(url('/auth/register.php')) ?>">Create your workspace <span>→</span></a>
        <a class="text-link" href="<?= e(url('/auth/login.php')) ?>">Already have an account? Sign in</a>
      </div>
      <div class="proof">
        <span class="avatar-stack"><b>A</b><b>M</b><b>J</b></span>
        <span>One calmer place to get things done</span>
      </div>
    </div>

    <div class="hero-art">
      <div class="art-orbit orbit-one"></div>
      <div class="art-orbit orbit-two"></div>
      <div class="sun-shape"></div>
      <div class="art-card">
        <div class="art-card-top">
          <span class="mini-brand"><i>W</i> workspace</span>
          <span class="tiny-dots">•••</span>
        </div>
        <div class="art-date">TODAY · YOUR OVERVIEW</div>
        <h3>Good things<br>are in motion.</h3>
        <div class="art-task">
          <span class="check">✓</span>
          <div><b>Project check-in</b><small>Team sync · 10:30 AM</small></div>
          <span class="task-pill">Soon</span>
        </div>
        <div class="art-task">
          <span class="check check-soft">✓</span>
          <div><b>Review work form</b><small>Operations · In progress</small></div>
          <span class="task-pill green">Ready</span>
        </div>
        <div class="art-progress"><span></span></div>
        <small class="progress-label">A little progress adds up.</small>
      </div>
      <span class="float-note note-top">✦ &nbsp; One clear view</span>
      <span class="float-note note-bottom">✓ &nbsp; Nice work today</span>
    </div>
  </section>

  <section class="landing-bottom">
    <span>BUILT FOR EVERYDAY TEAMWORK</span>
    <div><b>Tasks</b><b>Work forms</b><b>Team updates</b><b>Records</b></div>
  </section>
</main>
<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
