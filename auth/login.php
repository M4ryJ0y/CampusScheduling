<?php
require_once __DIR__ . '/../includes/functions.php';
if (current_user()) {
    redirect(dashboard_path());
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string) ($_POST['password'] ?? '');
    if ($email && $password !== '') {
        $statement = db()->prepare('SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $account = $statement->fetch();
        if ($account && (int) $account['is_active'] === 1 && password_verify($password, $account['password'])) {
            session_regenerate_id(true);
            unset($account['password'], $account['is_active']);
            $_SESSION['user'] = $account;
            log_activity('Signed in');
            redirect(dashboard_path());
        }
    }
    $error = 'Email or password is incorrect, or this account is inactive.';
}
$pageTitle = 'Sign in';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-card">
    <div class="auth-brand"><span class="brand-mark"><i class="fa-solid fa-building-columns"></i></span><div><h1>Campus Schedule</h1><p>Academic operations portal</p></div></div>
    <h2>Welcome back</h2><p class="text-secondary mb-4">Sign in with your campus account.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <label class="form-label" for="email">Email address</label>
        <input class="form-control form-control-lg mb-3" type="email" id="email" name="email" required autocomplete="username">
        <label class="form-label" for="password">Password</label>
        <input class="form-control form-control-lg mb-4" type="password" id="password" name="password" required autocomplete="current-password">
        <button class="btn btn-primary btn-lg w-100" type="submit">Sign in <i class="fa-solid fa-arrow-right ms-2"></i></button>
    </form>
    <div class="auth-foot">Need an account? Contact your campus administrator.</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>