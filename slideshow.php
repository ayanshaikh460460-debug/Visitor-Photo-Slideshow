<?php
require_once __DIR__ . '/db.php';
$photos = $pdo->query("SELECT title, visitor_name, image_name, created_at FROM photos WHERE status = 'approved' ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Slideshow | Moments Wall</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">M</span> Moments Wall</a>
    <nav class="main-nav"><a href="index.php">Home</a><a class="active" href="slideshow.php">Slideshow</a><a href="upload.php">Share a Photo</a><a class="nav-admin" href="login.php">Admin</a></nav>
</header>
<main class="section container slideshow-page">
    <div class="section-heading">
        <div><p class="eyebrow">The moments we've shared</p><h1>Community slideshow</h1><p class="muted">A collection of photos approved for everyone to enjoy.</p></div>
        <a class="button button-primary" href="upload.php">＋ Add your photo</a>
    </div>
    <?php if ($photos): ?>
        <div class="slideshow-grid">
            <?php foreach ($photos as $photo): ?>
                <article class="slide-card">
                    <div class="slide-image"><img src="uploads/<?= rawurlencode($photo['image_name']) ?>" alt="<?= e($photo['title']) ?>"></div>
                    <div class="slide-caption"><div><h2><?= e($photo['title']) ?></h2><p><?= $photo['visitor_name'] ? 'Shared by ' . e($photo['visitor_name']) : 'Shared by a visitor' ?></p></div><time><?= e(date('d M Y', strtotime($photo['created_at']))) ?></time></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><div class="empty-icon">▧</div><h2>No photos to show yet</h2><p>Approved visitor photos will appear here. You can submit the first one.</p><a class="button button-primary" href="upload.php">Upload a photo</a></div>
    <?php endif; ?>
</main>
<footer class="site-footer"><div class="container footer-inner"><a class="brand brand-footer" href="index.php"><span class="brand-mark">M</span> Moments Wall</a><p>Made for moments worth remembering.</p><span>© <?= date('Y') ?> Moments Wall</span></div></footer>
</body>
</html>
