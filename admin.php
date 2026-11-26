<?php
require_once __DIR__ . '/db.php';
require_admin();

if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

$actionError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $photoId = filter_input(INPUT_POST, 'photo_id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$photoId || !in_array($action, ['approve', 'delete'], true)) {
        $actionError = 'Invalid action.';
    } else {
        $stmt = $pdo->prepare("SELECT image_name FROM photos WHERE id = ?");
        $stmt->execute([$photoId]);
        $photo = $stmt->fetch();
        if (!$photo) {
            $actionError = 'Photo not found.';
        } elseif ($action === 'approve') {
            $update = $pdo->prepare("UPDATE photos SET status = 'approved' WHERE id = ?");
            $update->execute([$photoId]);
            set_flash('success', 'Photo approved and added to the public slideshow.');
            header('Location: admin.php');
            exit;
        } else {
            $delete = $pdo->prepare("DELETE FROM photos WHERE id = ?");
            $delete->execute([$photoId]);
            $file = __DIR__ . '/uploads/' . basename($photo['image_name']);
            if (is_file($file)) unlink($file);
            set_flash('success', 'Photo deleted.');
            header('Location: admin.php');
            exit;
        }
    }
}

$pending = $pdo->query("SELECT * FROM photos WHERE status = 'pending' ORDER BY created_at ASC")->fetchAll();
$approved = $pdo->query("SELECT * FROM photos WHERE status = 'approved' ORDER BY created_at DESC")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Admin Dashboard | Moments Wall</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">M</span> Moments Wall <span class="admin-label">ADMIN</span></a>
    <nav class="main-nav"><a href="index.php">View website</a><a href="slideshow.php">Public slideshow</a><a class="nav-admin" href="admin.php?logout=1">Log out</a></nav>
</header>
<main class="section container admin-page">
    <div class="admin-welcome"><div><p class="eyebrow">Control centre</p><h1>Welcome, <?= e($_SESSION['admin_username'] ?? 'Admin') ?></h1><p class="muted">Review visitor submissions and manage your public gallery.</p></div><a class="button button-primary" href="slideshow.php">View public gallery ↗</a></div>
    <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php if ($actionError): ?><div class="alert error"><?= e($actionError) ?></div><?php endif; ?>
    <div class="stats-grid">
        <div class="stat-card"><span>Awaiting review</span><strong><?= count($pending) ?></strong></div>
        <div class="stat-card"><span>Published photos</span><strong><?= count($approved) ?></strong></div>
        <div class="stat-card"><span>Total submissions</span><strong><?= count($pending) + count($approved) ?></strong></div>
    </div>

    <section class="admin-section">
        <div class="section-heading"><div><p class="eyebrow">Needs your attention</p><h2>Pending submissions</h2></div><span class="count-pill"><?= count($pending) ?> pending</span></div>
        <?php if ($pending): ?>
            <div class="admin-photo-grid">
                <?php foreach ($pending as $photo): ?>
                    <article class="admin-photo-card">
                        <img src="uploads/<?= rawurlencode($photo['image_name']) ?>" alt="<?= e($photo['title']) ?>">
                        <div class="admin-photo-info"><h3><?= e($photo['title']) ?></h3><p><?= $photo['visitor_name'] ? 'By ' . e($photo['visitor_name']) : 'Visitor name not provided' ?></p><small>Submitted <?= e(date('d M Y, h:i A', strtotime($photo['created_at']))) ?></small>
                            <div class="admin-actions">
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>"><input type="hidden" name="action" value="approve"><button class="button button-small button-success" type="submit">Approve</button></form>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>"><input type="hidden" name="action" value="delete"><button class="button button-small button-danger" type="submit">Delete</button></form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?><div class="empty-inline">You're all caught up. There are no pending photos.</div><?php endif; ?>
    </section>

    <section class="admin-section">
        <div class="section-heading"><div><p class="eyebrow">Live on the website</p><h2>Published photos</h2></div><span class="count-pill"><?= count($approved) ?> published</span></div>
        <?php if ($approved): ?>
            <div class="admin-photo-grid">
                <?php foreach ($approved as $photo): ?>
                    <article class="admin-photo-card">
                        <img src="uploads/<?= rawurlencode($photo['image_name']) ?>" alt="<?= e($photo['title']) ?>">
                        <div class="admin-photo-info"><h3><?= e($photo['title']) ?></h3><p><?= $photo['visitor_name'] ? 'By ' . e($photo['visitor_name']) : 'Visitor name not provided' ?></p><small>Published <?= e(date('d M Y', strtotime($photo['created_at']))) ?></small>
                            <div class="admin-actions"><span class="status-live">● Published</span>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>"><input type="hidden" name="action" value="delete"><button class="button button-small button-danger" type="submit">Delete</button></form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?><div class="empty-inline">No photos have been published yet.</div><?php endif; ?>
    </section>
</main>
<footer class="site-footer"><div class="container footer-inner"><a class="brand brand-footer" href="index.php"><span class="brand-mark">M</span> Moments Wall</a><p>Administrator dashboard</p><span>© <?= date('Y') ?> Moments Wall</span></div></footer>
</body>
</html>
