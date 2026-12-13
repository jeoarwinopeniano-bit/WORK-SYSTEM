<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/verification.php';

if (current_user()) {
    redirect(url('/dashboard/index.php'));
}

// Starting registration must not inherit a previous account's sign-in challenge.
unset(
    $_SESSION['pending_login_user_id'],
    $_SESSION['pending_login_email'],
    $_SESSION['pending_login_role'],
    $_SESSION['pending_login_username']
);

$error = '';
$success = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter your name, a valid email, and a password of at least 8 characters.';
    } else {
        try {
            $query = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $query->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $user = [
                'id' => (int) db()->lastInsertId(),
                'name' => $name,
                'email' => $email,
            ];

            $_SESSION['pending_verification_email'] = $email;
            try {
                issue_verification_code($user);
                $success = 'Your account was created. Enter the 6-digit code we sent to your email.';
            } catch (Throwable $mail_error) {
                error_log('Workspace registration verification failed: ' . $mail_error->getMessage());
                $error = 'Your account was created, but the code could not be sent. ' . workspace_mail_failure_help($mail_error);
            }
        } catch (PDOException $exception) {
            $error = 'That email is already registered. Try signing in instead.';
        }
    }
}

$auth_kicker = 'YOUR NEXT CHAPTER STARTS HERE';
$auth_title = 'A little more<br><em>room to grow.</em>';
$auth_subtitle = 'Create your account and give your team’s work a calm, organized home.';
$page_title = 'Create account';
require dirname(__DIR__, 2) . '/app/views/header.php';
?>
<main class="auth-wrap">
  <div class="auth-layout">
  <?php require dirname(__DIR__, 2) . '/app/views/auth-showcase.php'; ?>
  <section class="auth-card">
    <?php if ($success): ?>
      <span class="eyebrow">CHECK YOUR INBOX</span>
      <h1>One last step.</h1>
      <p class="muted"><?= e($success) ?></p>
      <p class="auth-switch"><a href="<?= e(url('/auth/email-verification.php?email=' . rawurlencode($email))) ?>">Enter your code</a></p>
    <?php else: ?>
      <span class="eyebrow">A FRESH START</span>
      <h1>Create your account.</h1>
      <p class="muted">Set up your personal workspace in a moment.</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
        <?php if (isset($_SESSION['pending_verification_email'])): ?>
          <p class="auth-switch"><a href="<?= e(url('/auth/email-verification.php?email=' . rawurlencode($_SESSION['pending_verification_email']))) ?>">Request a new verification code</a></p>
        <?php endif; ?>
      <?php endif; ?>

      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Your name
          <input name="name" required maxlength="100" autocomplete="name" placeholder="Alex Morgan" value="<?= e($_POST['name'] ?? '') ?>">
        </label>
        <label>Email address
          <input type="email" name="email" required autocomplete="email" placeholder="you@company.com" value="<?= e($email) ?>">
        </label>
        <label>Password
          <span class="password-field">
            <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
              <svg class="eye-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="eye-off-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.2 4.1M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.4-.6"/></svg>
            </button>
          </span>
          <small>Use at least 8 characters.</small>
        </label>
        <button class="button button-primary full" type="submit">Create account <span>→</span></button>
      </form>

      <p class="auth-switch">Already have an account? <a href="<?= e(url('/auth/login.php')) ?>">Sign in</a></p>
    <?php endif; ?>
  </section>
  </div>
</main>
<?php require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
