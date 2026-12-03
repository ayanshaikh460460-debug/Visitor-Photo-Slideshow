<?php
require_once __DIR__ . '/db.php';
require_admin();
$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($current, $admin['password_hash'])) $errors[] = 'Current password is incorrect.';
    if (strlen($new) < 10) $errors[] = 'New password must contain at least 10 characters.';
    if ($new !== $confirm) $errors[] = 'New passwords do not match.';
    if (!$errors) {
        $update = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $update->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['admin_id']]);
        session_regenerate_id(true);
        $success = 'Password changed successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Change Admin Password</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="login-body"><header class="site-header"><a class="brand" href="admin.php">Visitor Photo Slideshow — Admin</a></header>
<main class="login-page"><div class="login-card"><p class="eyebrow">Account security</p><h1>Change password</h1>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="login-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
<label for="new_password">New password</label><input id="new_password" name="new_password" type="password" minlength="10" autocomplete="new-password" required>
<label for="confirm_password">Confirm new password</label><input id="confirm_password" name="confirm_password" type="password" minlength="10" autocomplete="new-password" required>
<button class="button button-primary button-full" type="submit">Update password</button></form><p class="field-help">Use at least 10 characters. Choose a password you do not use on other websites.</p><a class="back-link centered" href="admin.php">← Back to dashboard</a></div></main></body></html>
