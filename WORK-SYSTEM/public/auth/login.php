<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/verification.php';

if (current_user()) {
    redirect(url('/dashboard/index.php'));
}

$error = '';
$pending_email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // A new sign-in attempt always starts a fresh, account-specific challenge.
    unset(
        $_SESSION['pending_login_user_id'],
        $_SESSION['pending_login_email'],
        $_SESSION['pending_login_role'],
        $_SESSION['pending_login_username'],
        $_SESSION['pending_verification_email']
    );
    $email = strtolower(trim($_POST['email'] ?? ''));
    $query = db()->prepare('SELECT * FROM users WHERE email = ?');
    $query->execute([$email]);
    $account = $query->fetch();

    if (!$account || !password_verify($_POST['password'] ?? '', $account['password_hash'])) {
        $error = 'Email or password did not match. Please try again.';
    } else {
        session_regenerate_id(true);
        unset($_SESSION['user_id']);
        $_SESSION['pending_login_user_id'] = (int) $account['id'];
        $_SESSION['pending_login_email'] = $account['email'];
        $pending_email = $account['email'];

        try {
            issue_verification_code($account);
            redirect(url('/auth/email-verification.php?email=' . rawurlencode($account['email'])));
        } catch (Throwable $mail_error) {
            error_log('Workspace sign-in code failed: ' . $mail_error->getMessage());
            $error = 'Your password is correct, but we could not send the sign-in code. ' . workspace_mail_failure_help($mail_error);
        }
    }
}

$auth_kicker = 'A LITTLE SPACE TO FOCUS';
$auth_title = 'Welcome back.<br><em>Let’s get moving.</em>';
$auth_subtitle = 'Pick up where you left off, with your team’s work all in one place.';
$page_title = 'Sign in';
require dirname(__DIR__, 2) . '/app/views/header.php';
?>
<main class="auth-wrap">
  <div class="auth-layout">
  <?php require dirname(__DIR__, 2) . '/app/views/auth-showcase.php'; ?>
  <section class="auth-card">
    <span class="eyebrow">WELCOME BACK</span>
    <h1>Good to see you.</h1>
    <p class="muted">Sign in to pick up where you left off.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($pending_email): ?>
      <p class="auth-switch"><a href="<?= e(url('/auth/email-verification.php?email=' . rawurlencode($pending_email))) ?>">Continue to verification or resend the code</a></p>
    <?php endif; ?>

    <form method="post" class="form-stack">
      <?= csrf_field() ?>
      <label>Email address
        <input type="email" name="email" required autocomplete="email" placeholder="you@company.com" value="<?= e($_POST['email'] ?? '') ?>">
      </label>
      <label>Password
        <span class="password-field">
          <input type="password" name="password" required autocomplete="current-password" placeholder="Your password">
          <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
            <svg class="eye-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="eye-off-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.2 4.1M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.4-.6"/></svg>
          </button>
        </span>
      </label>
      <button class="button button-primary full" type="submit">Sign in <span>→</span></button>
    </form>

    <p class="auth-switch">New to Workspace? <a href="<?= e(url('/auth/register.php')) ?>">Create an account</a></p>
  </section>
  </div>
</main>
<?php require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
