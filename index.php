<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    redirect(dashboard_path());
}
try {
    $admins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    redirect($admins === 0 ? 'setup.php' : 'auth/login.php');
} catch (PDOException) {
    redirect('setup.php');
}