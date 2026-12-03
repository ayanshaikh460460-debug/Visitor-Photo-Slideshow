<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_admin();

$actionError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $photoId = filter_input(INPUT_POST, 'photo_id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');
    if (!$photoId || !in_array($action, ['approve', 'reject', 'delete'], true)) {
        $actionError = 'Invalid action. Please refresh and try again.';
    } else {
        $stmt = $pdo->prepare('SELECT id, image_name, consent_given FROM photos WHERE id = ? LIMIT 1');
        $stmt->execute([$photoId]);
        $photo = $stmt->fetch();
        if (!$photo) {
            $actionError = 'Photo not found.';
        } elseif ($action === 'approve') {
            if ((int)$photo['consent_given'] !== 1) {
                $actionError = 'This photo cannot be approved because recorded public-display consent is missing.';
            } else {
                $update = $pdo->prepare("UPDATE photos SET status = 'approved' WHERE id = ?");
                $update->execute([$photoId]);
                set_flash('success', 'Photo approved. It can now appear in the public slideshow.');
                header('Location: admin.php'); exit;
            }
        } elseif ($action === 'reject') {
            $update = $pdo->prepare("UPDATE photos SET status = 'rejected' WHERE id = ?");
            $update->execute([$photoId]);
            set_flash('success', 'Photo rejected. It will not appear in the public slideshow.');
            header('Location: admin.php'); exit;
        } else {
            $pdo->beginTransaction();
            try {
                $delete = $pdo->prepare('DELETE FROM photos WHERE id = ?');
                $delete->execute([$photoId]);
                $pdo->commit();
                $file = __DIR__ . '/uploads/' . basename((string)$photo['image_name']);
                if (is_file($file)) @unlink($file);
                set_flash('success', 'Photo and its database record have been deleted.');
                header('Location: admin.php'); exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $actionError = 'Could not delete this photo. Please try again.';
            }
        }
    }
}

$stats = [
    'visitors' => (int)$pdo->query('SELECT COUNT(*) FROM visitors')->fetchColumn(),
    'photos' => (int)$pdo->query('SELECT COUNT(*) FROM photos')->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM photos WHERE status = 'pending'")->fetchColumn(),
    'approved' => (int)$pdo->query("SELECT COUNT(*) FROM photos WHERE status = 'approved' AND consent_given = 1")->fetchColumn(),
    'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM photos WHERE status = 'rejected'")->fetchColumn(),
];
$pending = $pdo->query("SELECT p.*, COALESCE(v.visitor_name, p.visitor_name, 'Visitor') AS display_name FROM photos p LEFT JOIN visitors v ON v.visitor_id = p.visitor_id WHERE p.status = 'pending' ORDER BY p.created_at ASC")->fetchAll();
$approved = $pdo->query("SELECT p.*, COALESCE(v.visitor_name, p.visitor_name, 'Visitor') AS display_name FROM photos p LEFT JOIN visitors v ON v.visitor_id = p.visitor_id WHERE p.status = 'approved' ORDER BY p.created_at DESC")->fetchAll();
$rejected = $pdo->query("SELECT p.*, COALESCE(v.visitor_name, p.visitor_name, 'Visitor') AS display_name FROM photos p LEFT JOIN visitors v ON v.visitor_id = p.visitor_id WHERE p.status = 'rejected' ORDER BY p.created_at DESC")->fetchAll();
$visitors = $pdo->query("SELECT v.visitor_id, v.visitor_name, v.visitor_code, v.created_at, COUNT(p.id) AS photo_count, COALESCE(SUM(CASE WHEN p.status = 'approved' AND p.consent_given = 1 THEN 1 ELSE 0 END), 0) AS approved_count FROM visitors v LEFT JOIN photos p ON p.visitor_id = v.visitor_id GROUP BY v.visitor_id, v.visitor_name, v.visitor_code, v.created_at ORDER BY v.created_at DESC")->fetchAll();
$visitorPhotos = $pdo->query("SELECT p.*, COALESCE(v.visitor_name, p.visitor_name, 'Visitor') AS display_name FROM photos p LEFT JOIN visitors v ON v.visitor_id = p.visitor_id ORDER BY p.visitor_id, p.created_at DESC")->fetchAll();
$photosByVisitor = [];
foreach ($visitorPhotos as $p) { $photosByVisitor[(int)($p['visitor_id'] ?? 0)][] = $p; }
$flash = get_flash();
function photo_card(array $photo, string $csrf): void { ?>
    <article class="photo-card">
        <img src="uploads/<?= rawurlencode(basename((string)$photo['image_name'])) ?>" alt="<?= e($photo['title']) ?>">
        <div class="photo-card-body">
            <h3><?= e($photo['title']) ?></h3>
            <p>Visitor: <strong><?= e($photo['display_name']) ?></strong></p>
            <p class="photo-meta">Uploaded <?= e(date('d M Y, h:i A', strtotime($photo['created_at']))) ?></p>
            <p class="photo-meta">Public-display consent: <strong><?= (int)$photo['consent_given'] === 1 ? 'Given' : 'Not recorded' ?></strong></p>
            <div class="action-row">
                <?php if ($photo['status'] !== 'approved' && (int)$photo['consent_given'] === 1): ?>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="photo_id" value="<?= (int)$photo['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-approve" type="submit">Approve</button></form>
                <?php endif; ?>
                <?php if ($photo['status'] !== 'rejected'): ?>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="photo_id" value="<?= (int)$photo['id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-reject" type="submit">Reject</button></form>
                <?php endif; ?>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="photo_id" value="<?= (int)$photo['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-delete" type="submit">Delete</button></form>
            </div>
        </div>
    </article>
<?php }
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Admin Dashboard | Visitor Photo Slideshow</title><link rel="stylesheet" href="assets/css/style.css">
<style>
.admin-wrap{max-width:1250px;margin:auto;padding:38px 22px 70px}.dash-head{display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;margin-bottom:28px}.dash-head h1{margin:4px 0}.dash-actions{display:flex;gap:10px;flex-wrap:wrap}.dash-btn{display:inline-block;padding:11px 16px;border-radius:10px;background:#172033;color:#fff;text-decoration:none;font-weight:700}.dash-btn.logout{background:#9b2637}.stat-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin:24px 0 34px}.stat-box{padding:20px;border:1px solid #e5e7eb;border-radius:15px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.05)}.stat-box span{display:block;color:#64748b;font-size:14px}.stat-box strong{display:block;font-size:32px;margin-top:6px;color:#172033}.dash-section{margin:36px 0}.dash-section h2{margin-bottom:16px}.photo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(245px,1fr));gap:18px}.photo-card{overflow:hidden;border:1px solid #e5e7eb;border-radius:15px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.05)}.photo-card>img{width:100%;height:190px;object-fit:cover;background:#e2e8f0}.photo-card-body{padding:15px}.photo-card h3{margin:0 0 8px}.photo-card p{margin:5px 0;color:#475569}.photo-meta{font-size:12px!important;color:#64748b!important}.action-row{display:flex;gap:7px;flex-wrap:wrap;margin-top:14px}.action-row form{margin:0}.btn{border:0;border-radius:8px;padding:8px 11px;font-weight:700;cursor:pointer}.btn-approve{background:#dcfce7;color:#166534}.btn-reject{background:#ffedd5;color:#9a3412}.btn-delete{background:#fee2e2;color:#991b1b}.visitor-list{display:grid;gap:14px}.visitor-card{padding:17px;border:1px solid #e2e8f0;border-radius:14px;background:#fff}.visitor-top{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.visitor-top h3{margin:0 0 5px}.visitor-code{font-family:monospace;overflow-wrap:anywhere;color:#475569}.visitor-photos{display:flex;gap:10px;overflow-x:auto;padding:12px 0 2px}.visitor-photos a{flex:0 0 120px}.visitor-photos img{width:120px;height:90px;object-fit:cover;border-radius:8px}.status-pill{font-size:12px;font-weight:700;padding:5px 8px;border-radius:30px;background:#f1f5f9;color:#334155}.empty-dash{padding:22px;background:#f8fafc;border-radius:12px;color:#64748b}.alert{margin:15px 0;padding:13px 16px;border-radius:10px}.alert.success{background:#dcfce7;color:#166534}.alert.error{background:#fee2e2;color:#991b1b}@media(max-width:600px){.admin-wrap{padding:24px 14px}.photo-card>img{height:170px}}
</style></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow <span class="admin-label">ADMIN</span></a><nav class="main-nav"><a href="index.php">View website</a><a href="slideshow.php">Public slideshow</a><form method="post" action="logout.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-admin" style="border:0;background:none;cursor:pointer" type="submit">Log out</button></form></nav></header>
<main class="admin-wrap">
<div class="dash-head"><div><p class="eyebrow">Private control centre</p><h1>Admin dashboard</h1><p class="muted">Welcome, <?= e($_SESSION['admin_username'] ?? 'Admin') ?>. Manage visitor submissions and privacy.</p></div><div class="dash-actions"><a class="dash-btn" href="slideshow.php">View slideshow ↗</a><a class="dash-btn" href="change_password.php">Change Password</a><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="dash-btn logout" type="submit">Log out</button></form></div></div>
<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<?php if ($actionError): ?><div class="alert error"><?= e($actionError) ?></div><?php endif; ?>
<div class="stat-row"><div class="stat-box"><span>Total visitors</span><strong><?= $stats['visitors'] ?></strong></div><div class="stat-box"><span>Total uploaded photos</span><strong><?= $stats['photos'] ?></strong></div><div class="stat-box"><span>Awaiting review</span><strong><?= $stats['pending'] ?></strong></div><div class="stat-box"><span>Approved & consented</span><strong><?= $stats['approved'] ?></strong></div><div class="stat-box"><span>Rejected</span><strong><?= $stats['rejected'] ?></strong></div></div>
<section class="dash-section"><h2>Pending photos</h2><?php if ($pending): ?><div class="photo-grid"><?php foreach ($pending as $photo) photo_card($photo, csrf_token()); ?></div><?php else: ?><div class="empty-dash">No photos are waiting for review.</div><?php endif; ?></section>
<section class="dash-section"><h2>All visitor details & previous photos</h2><?php if ($visitors): ?><div class="visitor-list"><?php foreach ($visitors as $visitor): $vPhotos=$photosByVisitor[(int)$visitor['visitor_id']] ?? []; ?><article class="visitor-card"><div class="visitor-top"><div><h3><?= e($visitor['visitor_name']) ?></h3><div class="visitor-code">Visitor code: <?= e($visitor['visitor_code']) ?></div><small>Registered <?= e(date('d M Y', strtotime($visitor['created_at']))) ?></small></div><div><span class="status-pill"><?= (int)$visitor['photo_count'] ?> uploaded</span> <span class="status-pill"><?= (int)$visitor['approved_count'] ?> approved</span></div></div><?php if ($vPhotos): ?><div class="visitor-photos"><?php foreach ($vPhotos as $vp): ?><a href="uploads/<?= rawurlencode(basename((string)$vp['image_name'])) ?>" target="_blank" rel="noopener"><img src="uploads/<?= rawurlencode(basename((string)$vp['image_name'])) ?>" alt="<?= e($vp['title']) ?>"><small><?= e(ucfirst($vp['status'])) ?></small></a><?php endforeach; ?></div><?php else: ?><p class="photo-meta">No photos uploaded yet.</p><?php endif; ?></article><?php endforeach; ?></div><?php else: ?><div class="empty-dash">No visitors registered yet.</div><?php endif; ?></section>
<section class="dash-section"><h2>Approved photos</h2><?php if ($approved): ?><div class="photo-grid"><?php foreach ($approved as $photo) photo_card($photo, csrf_token()); ?></div><?php else: ?><div class="empty-dash">No approved photos.</div><?php endif; ?></section>
<section class="dash-section"><h2>Rejected photos</h2><?php if ($rejected): ?><div class="photo-grid"><?php foreach ($rejected as $photo) photo_card($photo, csrf_token()); ?></div><?php else: ?><div class="empty-dash">No rejected photos.</div><?php endif; ?></section>
</main>
</body></html>
