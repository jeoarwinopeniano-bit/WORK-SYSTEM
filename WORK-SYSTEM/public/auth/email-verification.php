<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/verification.php';

$error = '';
$message = '';
$verified = false;
$is_login_challenge = !empty($_SESSION['pending_login_user_id']);
$pending_login_id = $is_login_challenge ? (int) $_SESSION['pending_login_user_id'] : 0;
$pending_login_email = $is_login_challenge ? (string) ($_SESSION['pending_login_email'] ?? '') : '';
$email = $is_login_challenge
    ? $pending_login_email
    : strtolower(trim($_GET['email'] ?? $_SESSION['pending_verification_email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'verify';
    $email = $is_login_challenge
        ? $pending_login_email
        : strtolower(trim($_POST['email'] ?? ''));

    try {
        ensure_email_verification_schema();

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter the email address used for your account.';
        } elseif ($action === 'resend') {
        if ($is_login_challenge) {
            $query = db()->prepare('SELECT id, name, email, email_verified_at FROM users WHERE id = ? AND email = ?');
            $query->execute([$pending_login_id, $email]);
        } else {
            $query = db()->prepare('SELECT id, name, email, email_verified_at FROM users WHERE email = ?');
            $query->execute([$email]);
        }
        $account = $query->fetch();

        if (!$account || (!empty($account['email_verified_at']) && !$is_login_challenge)) {
            $message = 'If that address belongs to an account that needs a code, a new code has been sent.';
        } else {
            try {
                issue_verification_code($account);
                $message = 'A new 6-digit code has been sent. It expires in 10 minutes.';
            } catch (PDOException $database_error) {
                throw $database_error;
            } catch (Throwable $mail_error) {
                error_log('Workspace verification resend failed: ' . $mail_error->getMessage());
                $error = workspace_mail_failure_help($mail_error);
            }
        }
    } else {
        $code = trim($_POST['code'] ?? '');
        if (!preg_match('/^\d{6}$/', $code)) {
            $error = 'Enter the 6-digit code from your email.';
        } else {
            if ($is_login_challenge) {
                $query = db()->prepare('SELECT id, name, email, email_verified_at, email_verification_code_hash, email_verification_attempts, (email_verification_expires_at > UTC_TIMESTAMP()) AS code_is_valid FROM users WHERE id = ? AND email = ?');
                $query->execute([$pending_login_id, $email]);
            } else {
                $query = db()->prepare('SELECT id, name, email, email_verified_at, email_verification_code_hash, email_verification_attempts, (email_verification_expires_at > UTC_TIMESTAMP()) AS code_is_valid FROM users WHERE email = ?');
                $query->execute([$email]);
            }
            $account = $query->fetch();

            if (!$account) {
                $error = 'We could not find that account. Check the email address and try again.';
            } elseif (!empty($account['email_verified_at']) && !$is_login_challenge) {
                $error = 'This email is already verified. Sign in to receive a sign-in code.';
            } elseif ((int) $account['email_verification_attempts'] >= 5) {
                $error = 'Too many incorrect attempts. Request a new code to continue.';
            } elseif (empty($account['code_is_valid']) || empty($account['email_verification_code_hash'])) {
                $error = 'Your code expired. Request a new one to continue.';
            } elseif (!password_verify($code, $account['email_verification_code_hash'])) {
                $query = db()->prepare('UPDATE users SET email_verification_attempts = email_verification_attempts + 1 WHERE id = ?');
                $query->execute([$account['id']]);
                $error = 'That code is incorrect. Check the email and try again.';
            } else {
                if (empty($account['email_verified_at'])) {
                    $query = db()->prepare('UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE id = ?');
                    $query->execute([$account['id']]);
                }

                $query = db()->prepare('UPDATE users SET email_verification_code_hash = NULL, email_verification_attempts = 0, email_verification_expires_at = NULL WHERE id = ?');
                $query->execute([$account['id']]);

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $account['id'];
                unset($_SESSION['pending_login_user_id'], $_SESSION['pending_login_email'], $_SESSION['pending_verification_email']);
                redirect(url('/dashboard/index.php'));
            }
        }
        }
    } catch (PDOException $database_error) {
        error_log('Workspace verification database error: ' . $database_error->getMessage());
        $sql_state = (string) $database_error->getCode();
        if ($sql_state === '42S22') {
            $error = 'The app could not add the verification fields to the database. Check that config/database.php connects as a MySQL user allowed to change the work_management table.';
        } elseif ($sql_state === '42S02') {
            $error = 'The work_management database tables are missing. Import database/schema.sql in phpMyAdmin, then try again.';
        } else {
            $error = 'The database could not complete verification. Start MySQL in XAMPP and check the database name and login in config/database.php.';
        }
    } catch (Throwable $verification_error) {
        error_log('Workspace verification error: ' . $verification_error->getMessage());
        $error = 'Verification could not be completed right now. Please try again.';
    }
}

$auth_kicker = $is_login_challenge ? 'ONE MORE MOMENT' : 'ALMOST THERE';
$auth_title = $is_login_challenge ? 'A safer sign-in.<br><em>Just for you.</em>' : 'Your workspace<br><em>is almost ready.</em>';
$auth_subtitle = 'A quick email check helps keep your workspace and account secure.';
$page_title = 'Verify email';
require dirname(__DIR__, 2) . '/app/views/header.php';
?>
<main class="auth-wrap">
  <div class="auth-layout">
  <?php require dirname(__DIR__, 2) . '/app/views/auth-showcase.php'; ?>
  <section class="auth-card">
    <?php if ($verified): ?>
      <span class="eyebrow">EMAIL VERIFIED</span>
      <h1>You’re all set.</h1>
      <p class="muted"><?= e($message) ?></p>
      <p class="auth-switch"><a href="<?= e(url('/auth/login.php')) ?>">Sign in to Workspace</a></p>
    <?php else: ?>
      <span class="eyebrow"><?= $is_login_challenge ? 'SIGN-IN SECURITY' : 'EMAIL VERIFICATION' ?></span>
      <h1>Enter your code.</h1>
      <p class="muted">Enter the 6-digit code sent to <?= e($email ?: 'your email address') ?>. It expires in 10 minutes.</p>
      <p class="verification-hint">If you requested another code, use the newest email. A new code replaces the previous one.</p>

      <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify">
        <?php if ($is_login_challenge): ?>
          <input type="hidden" name="email" value="<?= e($email) ?>">
        <?php else: ?>
          <label>Email address
            <input type="email" name="email" required autocomplete="email" value="<?= e($email) ?>" placeholder="you@company.com">
          </label>
        <?php endif; ?>
        <label>6-digit code
          <input type="text" name="code" required inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000">
        </label>
        <button class="button button-primary full" type="submit">Verify and continue <span>→</span></button>
      </form>

      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <?php if ($is_login_challenge): ?>
          <input type="hidden" name="email" value="<?= e($email) ?>">
        <?php else: ?>
          <label>Email address for a new code
            <input type="email" name="email" required autocomplete="email" value="<?= e($email) ?>" placeholder="you@company.com">
          </label>
        <?php endif; ?>
        <button class="button button-small full" type="submit">Send a new code</button>
      </form>

      <p class="auth-switch"><a href="<?= e(url('/auth/login.php')) ?>">Return to sign in</a></p>
    <?php endif; ?>
  </section>
  </div>
</main>
<?php require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
