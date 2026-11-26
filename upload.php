<?php
require_once __DIR__ . '/db.php';

$errors = [];
$title = '';
$visitorName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $visitorName = trim((string) ($_POST['visitor_name'] ?? ''));

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Please enter a title of 1 to 100 characters.';
    }
    if (mb_strlen($visitorName) > 80) {
        $errors[] = 'Name must be 80 characters or fewer.';
    }
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please choose an image to upload.';
    } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
        $errors[] = 'Image size must be 5 MB or less.';
    } else {
        $tmp = $_FILES['photo']['tmp_name'];
        $imageInfo = @getimagesize($tmp);
        $mime = $imageInfo['mime'] ?? '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$imageInfo || !isset($allowed[$mime])) {
            $errors[] = 'Only valid JPG, PNG, and WEBP images are allowed.';
        }
    }

    if (!$errors) {
        $extension = $allowed[$mime];
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $uploadPath = __DIR__ . '/uploads/' . $fileName;
        if (!move_uploaded_file($tmp, $uploadPath)) {
            $errors[] = 'The image could not be saved. Check uploads folder permissions.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO photos (title, visitor_name, image_name, status) VALUES (?, ?, ?, 'pending')");
                $stmt->execute([$title, $visitorName !== '' ? $visitorName : null, $fileName]);
                set_flash('success', 'Thank you! Your photo was submitted and will appear after admin approval.');
                header('Location: upload.php');
                exit;
            } catch (Throwable $e) {
                if (is_file($uploadPath)) {
                    unlink($uploadPath);
                }
                $errors[] = 'Could not save your photo details. Please try again.';
            }
        }
    }
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share a Photo | Moments Wall</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">M</span> Moments Wall</a>
    <nav class="main-nav"><a href="index.php">Home</a><a href="slideshow.php">Slideshow</a><a class="active" href="upload.php">Share a Photo</a><a class="nav-admin" href="login.php">Admin</a></nav>
</header>
<main class="form-page">
    <div class="container narrow-container">
        <a class="back-link" href="index.php">← Back to home</a>
        <div class="form-intro"><p class="eyebrow">Your moment matters</p><h1>Share a photo</h1><p>Add your favourite moment to our community gallery.</p></div>
        <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert error"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form class="form-card" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="title">Photo title <span class="required">*</span></label>
            <input id="title" name="title" type="text" maxlength="100" value="<?= e($title) ?>" placeholder="e.g. A wonderful evening" required>
            <label for="visitor_name">Your name <span class="optional">(optional)</span></label>
            <input id="visitor_name" name="visitor_name" type="text" maxlength="80" value="<?= e($visitorName) ?>" placeholder="How should we credit you?">
            <label for="photo">Choose your image <span class="required">*</span></label>
            <input class="file-input" id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            <p class="field-help">JPG, PNG or WEBP · Maximum file size: 5 MB</p>
            <div class="notice-box"><strong>Before it goes live</strong><p>Every submission is reviewed by an administrator before it appears in the public slideshow.</p></div>
            <button class="button button-primary button-full" type="submit">Submit photo <span aria-hidden="true">→</span></button>
        </form>
    </div>
</main>
<footer class="site-footer"><div class="container footer-inner"><a class="brand brand-footer" href="index.php"><span class="brand-mark">M</span> Moments Wall</a><p>Made for moments worth remembering.</p><span>© <?= date('Y') ?> Moments Wall</span></div></footer>
</body>
</html>
