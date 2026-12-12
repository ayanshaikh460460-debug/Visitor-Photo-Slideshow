<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/session.php';
$count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) { $message = 'Invalid request. Refresh and try again.'; }
    else {
        $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $password = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) { $message = 'Enter a name, valid email and password of at least 10 characters.'; }
        else {
            $q = $pdo->prepare('INSERT INTO admins (full_name,email,password_hash) VALUES (:n,:e,:p)');
            $q->execute(['n'=>$name,'e'=>$email,'p'=>password_hash($password, PASSWORD_DEFAULT)]);
            $message = 'Admin account created. Delete admin/setup.php now, then sign in.';
            $count = 1;
        }
    }
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Setup</title><link rel="stylesheet" href="../assets/css/rewards.css"></head><body><main class="panel narrow"><h1>First Admin Setup</h1><?php if($message): ?><p class="notice"><?=e($message)?></p><?php endif; ?><?php if($count===0): ?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Full name<input name="full_name" required></label><label>Email<input type="email" name="email" required></label><label>Password (minimum 10 characters)<input type="password" name="password" minlength="10" required></label><button>Create Admin</button></form><?php else: ?><p>An admin account already exists. Setup is disabled.</p><a class="button" href="login.php">Admin Login</a><?php endif; ?></main></body></html>
