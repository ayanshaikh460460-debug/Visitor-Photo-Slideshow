<?php
require_once __DIR__ . '/db.php';
$total = (int) $pdo->query("SELECT COUNT(*) FROM photos WHERE status = 'approved' AND consent_given = 1")->fetchColumn();
$recent = $pdo->query("SELECT id, title, image_name FROM photos WHERE status = 'approved' AND consent_given = 1 ORDER BY created_at DESC LIMIT 3")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Photo Slideshow | Visitor Photo Gallery</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow</a>
    <nav class="main-nav">
        <a class="active" href="index.php">Home</a>
        <a href="slideshow.php">Slideshow</a>
        <a href="upload.php">Share a Photo</a>
        <a class="nav-admin" href="login.php">Admin</a>
    </nav>
</header>

<main>
    <?php if ($flash): ?>
        <div class="container"><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div></div>
    <?php endif; ?>

    <section class="hero">
        <div class="hero-content">
            <p class="eyebrow">A gallery made by everyone</p>
            <h1>Every picture tells<br><span>a beautiful story.</span></h1>
            <p class="hero-copy">Share a moment, celebrate an occasion, and see the memories visitors have captured together.</p>
            <div class="hero-actions">
                <a class="button button-light" href="upload.php">Upload your photo <span aria-hidden="true">→</span></a>
                <a class="button button-outline-light" href="slideshow.php">View slideshow</a>
            </div>
            <div class="hero-stat"><strong><?= $total ?></strong><span>approved memories in the gallery</span></div>
        </div>
        <div class="hero-decoration" aria-hidden="true">
            <div class="photo-card photo-card-one"><div class="photo-placeholder peach">✦</div><span>Little moments</span></div>
            <div class="photo-card photo-card-two"><div class="photo-placeholder blue">⌁</div><span>Big memories</span></div>
            <div class="photo-card photo-card-three"><div class="photo-placeholder yellow">♡</div><span>Shared together</span></div>
        </div>
    </section>

    <section class="section container">
        <div class="section-heading">
            <div><p class="eyebrow">How it works</p><h2>Make memories part of the story</h2></div>
            <p>It only takes a moment to add yours.</p>
        </div>
        <div class="steps-grid">
            <article class="step-card"><span class="step-number">01</span><div class="step-icon">↥</div><h3>Choose a photo</h3><p>Select a JPG, PNG, or WEBP image from your device.</p></article>
            <article class="step-card"><span class="step-number">02</span><div class="step-icon">✎</div><h3>Add your details</h3><p>Give your photo a title and optionally add your name.</p></article>
            <article class="step-card"><span class="step-number">03</span><div class="step-icon">▣</div><h3>See it in the gallery</h3><p>After admin approval, your photo appears in the public slideshow.</p></article>
        </div>
    </section>

    <section class="section gallery-preview">
        <div class="container">
            <div class="section-heading">
                <div><p class="eyebrow">Community gallery</p><h2>Recently shared moments</h2></div>
                <a class="text-link" href="slideshow.php">Explore all photos →</a>
            </div>
            <?php if ($recent): ?>
                <div class="preview-grid">
                    <?php foreach ($recent as $photo): ?>
                        <a class="preview-card" href="slideshow.php">
                            <img src="uploads/<?= rawurlencode($photo['image_name']) ?>" alt="<?= e($photo['title']) ?>">
                            <span><?= e($photo['title']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><div class="empty-icon">▧</div><h3>Your gallery starts here</h3><p>No approved photos yet. Be the first to share a memory.</p><a class="button button-primary" href="upload.php">Share the first photo</a></div>
            <?php endif; ?>
        </div>
    </section>
</main>

<footer class="site-footer"><div class="container footer-inner"><a class="brand brand-footer" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow</a><p>Made for moments worth remembering.</p><span>© <?= date('Y') ?> Visitor Photo Slideshow</span></div></footer>
</body>
</html>
