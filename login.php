<?php
require_once __DIR__ . '/db.php';
if (is_admin()) {
    header('Location: admin.php');
    exit;
}
$error = '';
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: admin.php');
        exit;
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Visitor Photo Slideshow</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow</a><nav class="main-nav"><a href="index.php">Home</a><a href="slideshow.php">Slideshow</a><a href="upload.php">Share a Photo</a></nav></header>
<main class="login-page">
    <div class="login-card">
        <div class="login-symbol">M</div>
        <p class="eyebrow">Private area</p>
        <h1>Admin sign in</h1>
        <p class="muted">Sign in to review and manage visitor photos.</p>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($adminCount === 0): ?>
            <div class="notice-box"><strong>First-time setup</strong><p>No administrator exists yet. Open <a href="setup_admin.php">the one-time admin setup page</a> to create your login.</p></div>
        <?php else: ?>
            <form method="post" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="username">Username</label><input id="username" name="username" type="text" autocomplete="username" required>
                <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="button button-primary button-full" type="submit">Sign in →</button>
            </form>
        <?php endif; ?>
        <a class="back-link centered" href="index.php">← Return to website</a>
    </div>
</main>
</body>
</html>
