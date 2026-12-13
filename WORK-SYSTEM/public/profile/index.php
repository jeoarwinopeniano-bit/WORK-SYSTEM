<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_login();
$user = current_user();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));

    if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a name and valid email address.';
    } else {
        try {
            $query = db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
            $query->execute([$name, $email, $user['id']]);
            flash('Your profile was updated.');
            redirect(url('/profile/index.php'));
        } catch (PDOException $exception) {
            $error = 'That email address is already in use.';
        }
    }
}

$page_title = 'My profile';
require dirname(__DIR__, 2) . '/app/views/header.php';
require dirname(__DIR__, 2) . '/app/views/sidebar.php';
?>
<main class="content">
  <div class="page-heading">
    <div>
      <span class="eyebrow">YOUR ACCOUNT</span>
      <h1>My profile</h1>
      <p class="muted">Keep your account details up to date.</p>
    </div>
  </div>

  <section class="section-card form-card">
    <h2>Personal details</h2>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="form-stack">
      <?= csrf_field() ?>
      <label>Your name<input name="name" required maxlength="100" value="<?= e($user['name']) ?>"></label>
      <label>Email address<input type="email" name="email" required value="<?= e($user['email']) ?>"></label>
      <button class="button button-primary" type="submit">Save changes <span>→</span></button>
    </form>
  </section>
</main>
<?php $user = $user; require dirname(__DIR__, 2) . '/app/views/footer.php'; ?>
