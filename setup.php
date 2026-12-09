<?php
require_once __DIR__ . '/includes/functions.php';
$message = '';
$error = '';
try {
    $count = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($count > 0) {
        $message = 'An administrator already exists. The installer is locked.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        if ($name === '' || !$email || strlen($password) < 10) {
            $error = 'Enter a name, valid email, and password with at least 10 characters.';
        } else {
            $statement = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, \'admin\')');
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $message = 'Administrator created. Sign in, then remove setup.php from the web root.';
        }
    }
} catch (PDOException $exception) {
    $error = 'Database is not ready. Run database/campus_scheduling_db.sql and check the database connection settings.';
}
$pageTitle = 'Initial setup';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="auth-brand"><span class="brand-mark"><i class="fa-solid fa-building-columns"></i></span><div><h1>Initial setup</h1><p>Create the first administrator account</p></div></div>
    <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><a class="btn btn-primary w-100" href="<?= e(url('auth/login.php')) ?>">Continue to sign in</a><?php else: ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post"><?= csrf_field() ?><label class="form-label" for="name">Full name</label><input class="form-control mb-3" id="name" name="name" required><label class="form-label" for="email">Administrator email</label><input class="form-control mb-3" type="email" id="email" name="email" required><label class="form-label" for="password">Password (10+ characters)</label><input class="form-control mb-4" type="password" id="password" name="password" minlength="10" required><button class="btn btn-primary w-100">Create administrator</button></form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>