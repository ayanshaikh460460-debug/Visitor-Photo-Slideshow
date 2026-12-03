<?php
require_once __DIR__ . '/db.php';
$count = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
$errors = [];

if ($count > 0) {
    http_response_code(403);
    exit('An administrator already exists. For security, this setup page is disabled.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{4,40}$/', $username)) $errors[] = 'Username must be 4–40 characters (letters, numbers, dot, underscore or hyphen).';
    if (strlen($password) < 10) $errors[] = 'Password must contain at least 10 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        set_flash('success', 'Admin account created. You can now sign in.');
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>First Admin Setup | Visitor Photo Slideshow</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="login-body">
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow</a></header>
<main class="login-page"><div class="login-card">
    <div class="login-symbol">M</div><p class="eyebrow">One-time setup</p><h1>Create admin account</h1><p class="muted">Create the first administrator account for this website.</p>
    <?php if ($errors): ?><div class="alert error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="login-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="username">Username</label><input id="username" name="username" minlength="4" maxlength="40" required value="<?= e($_POST['username'] ?? '') ?>">
        <label for="password">Password</label><input id="password" name="password" type="password" minlength="10" required>
        <label for="confirm_password">Confirm password</label><input id="confirm_password" name="confirm_password" type="password" minlength="10" required>
        <button class="button button-primary button-full" type="submit">Create admin →</button>
    </form>
    <p class="field-help">Use a strong password with at least 10 characters. This page automatically disables after the first admin is created.</p>
</div></main>
</body>
</html>
