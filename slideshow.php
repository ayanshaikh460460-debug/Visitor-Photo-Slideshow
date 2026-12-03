<?php
require_once __DIR__ . '/db.php';

// Keep the approved-photo list in a stable order so each 5-second refresh
// selects the next photo. All approved photos are included, regardless of
// whether the visitor is new or returning.
$photos = $pdo->query(
    "SELECT title, visitor_name, image_name, created_at
     FROM photos
     WHERE status = 'approved' AND consent_given = 1
     ORDER BY created_at ASC, id ASC"
)->fetchAll();

$totalPhotos = count($photos);
$slideDuration = 5;
$currentIndex = $totalPhotos > 0
    ? (int) (intdiv(time(), $slideDuration) % $totalPhotos)
    : 0;
$currentPhoto = $totalPhotos > 0 ? $photos[$currentIndex] : null;

// PHP/HTML-only automatic advance: reload every five seconds.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="5">
    <title>Community TV Slideshow</title>
    <style>
        * { box-sizing: border-box; }
        html, body { width: 100%; min-height: 100%; margin: 0; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            overflow: hidden;
            background: #080b12;
            color: #fff;
            font-family: Arial, Helvetica, sans-serif;
        }
        .tv-screen {
            position: relative;
            display: flex;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            align-items: center;
            justify-content: center;
            padding: clamp(14px, 3vw, 42px);
            background: radial-gradient(ellipse at center, #202a3b 0%, #0b101a 68%, #05070c 100%);
        }
        .slide {
            position: relative;
            display: flex;
            width: 100%;
            height: calc(100vh - clamp(28px, 6vw, 84px));
            height: calc(100dvh - clamp(28px, 6vw, 84px));
            max-width: 1800px;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: clamp(8px, 1.5vw, 22px);
            background: #111827;
            box-shadow: 0 20px 80px rgba(0,0,0,.55);
        }
        .slide-photo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #080b12;
        }
        .caption {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            padding: clamp(18px, 3.5vw, 48px);
            background: linear-gradient(transparent, rgba(0,0,0,.88));
        }
        .photo-title {
            margin: 0 0 8px;
            font-size: clamp(22px, 4vw, 54px);
            line-height: 1.12;
            overflow-wrap: anywhere;
            text-shadow: 0 2px 12px rgba(0,0,0,.5);
        }
        .visitor-name {
            margin: 0;
            color: #f1f5f9;
            font-size: clamp(15px, 2vw, 27px);
            text-shadow: 0 2px 8px rgba(0,0,0,.7);
        }
        .slide-count {
            position: absolute;
            top: clamp(12px, 2vw, 26px);
            right: clamp(12px, 2vw, 26px);
            z-index: 2;
            padding: 9px 14px;
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 999px;
            background: rgba(0,0,0,.48);
            color: #fff;
            font-size: clamp(12px, 1.3vw, 17px);
        }
        .progress-track {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 3;
            height: 5px;
            background: rgba(255,255,255,.18);
        }
        .progress-bar {
            width: 0;
            height: 100%;
            background: #fff;
            animation: progress 5s linear forwards;
        }
        @keyframes progress { from { width: 0; } to { width: 100%; } }
        .empty-state {
            max-width: 760px;
            padding: 30px;
            text-align: center;
        }
        .empty-state h1 { margin: 0 0 12px; font-size: clamp(28px, 5vw, 58px); }
        .empty-state p { margin: 0; color: #cbd5e1; font-size: clamp(16px, 2vw, 24px); line-height: 1.5; }
        .empty-state a { display: inline-block; margin-top: 24px; color: #fff; font-size: 17px; }
        @media (max-aspect-ratio: 4/3) {
            .slide-photo { object-fit: contain; }
            .caption { padding-bottom: clamp(24px, 6vw, 42px); }
        }
    </style>
</head>
<body>
<main class="tv-screen">
    <?php if ($currentPhoto): ?>
        <section class="slide" aria-label="Community photo slideshow">
            <span class="slide-count"><?= e((string) ($currentIndex + 1)) ?> / <?= e((string) $totalPhotos) ?></span>
            <img
                class="slide-photo"
                src="uploads/<?= rawurlencode(basename((string) $currentPhoto['image_name'])) ?>"
                alt="<?= e($currentPhoto['title'] ?: 'Visitor photo') ?>"
            >
            <div class="caption">
                <?php if (!empty($currentPhoto['title'])): ?>
                    <h1 class="photo-title"><?= e($currentPhoto['title']) ?></h1>
                <?php endif; ?>
                <p class="visitor-name">Shared by <?= e($currentPhoto['visitor_name'] ?: 'A visitor') ?></p>
            </div>
            <div class="progress-track"><div class="progress-bar"></div></div>
        </section>
    <?php else: ?>
        <section class="empty-state">
            <h1>No approved photos yet</h1>
            <p>Photos will appear here automatically after an administrator approves them.</p>
            <a href="index.php">Return to website</a>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
