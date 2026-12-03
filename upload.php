<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$errors = [];
$success = '';
$visitorCodeToShow = '';
$nameValue = '';
$codeValue = '';

/** Return the actual visitor primary-key column used by this database. */
function visitor_primary_key(PDO $pdo): string
{
    $columns = $pdo->query('SHOW COLUMNS FROM visitors')->fetchAll();
    $names = array_column($columns, 'Field');
    if (in_array('visitor_id', $names, true)) return 'visitor_id';
    if (in_array('id', $names, true)) return 'id';
    throw new RuntimeException('The visitors table must contain visitor_id or id as its primary key.');
}

/** Create a unique visitor code. */
function create_visitor_code(PDO $pdo): string
{
    do {
        $code = strtoupper(bin2hex(random_bytes(12)));
        $check = $pdo->prepare('SELECT visitor_code FROM visitors WHERE visitor_code = ? LIMIT 1');
        $check->execute([$code]);
    } while ($check->fetchColumn());
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nameValue = trim((string)($_POST['visitor_name'] ?? ''));
    $codeValue = strtoupper(trim((string)($_POST['visitor_code'] ?? '')));
    $consentGiven = isset($_POST['public_consent']) && $_POST['public_consent'] === '1';

    if (!$consentGiven) $errors[] = 'Please confirm your consent before uploading photos for public display.';
    if ($nameValue === '' || text_length($nameValue) > 80) $errors[] = 'Please enter your name (maximum 80 characters).';

    if (!isset($_FILES['photos']) || !is_array($_FILES['photos']['name'] ?? null)) {
        $errors[] = 'Please select at least one photo.';
    }

    $filesToSave = [];
    if (!$errors) {
        $names = $_FILES['photos']['name'];
        $tmpNames = $_FILES['photos']['tmp_name'];
        $sizes = $_FILES['photos']['size'];
        $uploadErrors = $_FILES['photos']['error'];

        if (count($names) > 10) {
            $errors[] = 'You can upload a maximum of 10 photos at a time.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            foreach ($names as $i => $originalName) {
                $uploadError = (int)($uploadErrors[$i] ?? UPLOAD_ERR_NO_FILE);
                if ($uploadError === UPLOAD_ERR_NO_FILE) continue;
                if ($uploadError !== UPLOAD_ERR_OK) {
                    $errors[] = $uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
                        ? 'One selected photo is larger than the server upload limit.'
                        : 'One of the selected photos could not be uploaded. Please try again.';
                    continue;
                }
                $size = (int)($sizes[$i] ?? 0);
                if ($size <= 0 || $size > 5 * 1024 * 1024) {
                    $errors[] = e((string)$originalName) . ' exceeds the 5 MB limit or is empty.';
                    continue;
                }
                $tmp = (string)($tmpNames[$i] ?? '');
                if (!is_uploaded_file($tmp)) {
                    $errors[] = 'An invalid upload was detected.';
                    continue;
                }
                $mime = $finfo->file($tmp);
                $imageInfo = @getimagesize($tmp);
                if (!isset($allowed[$mime]) || !$imageInfo || ($imageInfo['mime'] ?? '') !== $mime) {
                    $errors[] = e((string)$originalName) . ' is not a valid JPG, JPEG, PNG, or WEBP image.';
                    continue;
                }
                $filesToSave[] = [
                    'tmp' => $tmp,
                    'extension' => $allowed[$mime],
                    'title' => pathinfo((string)$originalName, PATHINFO_FILENAME),
                ];
            }
            if (!$filesToSave && !$errors) $errors[] = 'Please select at least one valid photo.';
        }
    }

    if (!$errors) {
        try {
            $visitorPk = visitor_primary_key($pdo);
            // Column name is selected from a strict allow-list above, not user input.
            $visitor = null;
            if ($codeValue !== '') {
                $stmt = $pdo->prepare("SELECT `$visitorPk` AS visitor_key, visitor_name FROM visitors WHERE visitor_code = ? LIMIT 1");
                $stmt->execute([$codeValue]);
                $visitor = $stmt->fetch();
                if (!$visitor) {
                    $errors[] = 'Visitor code not found. Please check the code and try again.';
                } elseif (text_lower((string)$visitor['visitor_name']) !== text_lower($nameValue)) {
                    $errors[] = 'The name does not match this visitor code.';
                }
            }

            if (!$errors) {
                $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                    throw new RuntimeException('The uploads folder could not be created.');
                }
                if (!is_writable($uploadDir)) throw new RuntimeException('The uploads folder is not writable.');

                $photoColumns = array_column($pdo->query('SHOW COLUMNS FROM photos')->fetchAll(), 'Field');
                foreach (['visitor_id', 'image_name', 'status'] as $requiredColumn) {
                    if (!in_array($requiredColumn, $photoColumns, true)) {
                        throw new RuntimeException('The photos table is missing required column: ' . $requiredColumn);
                    }
                }

                $savedPaths = [];
                $pdo->beginTransaction();
                try {
                    if (!$visitor) {
                        $newCode = create_visitor_code($pdo);
                        $stmt = $pdo->prepare('INSERT INTO visitors (visitor_name, visitor_code) VALUES (?, ?)');
                        $stmt->execute([$nameValue, $newCode]);
                        $visitorId = (int)$pdo->lastInsertId();
                        $visitorCodeToShow = $newCode;
                    } else {
                        $visitorId = (int)$visitor['visitor_key'];
                        $visitorCodeToShow = $codeValue;
                    }

                    $insertColumns = ['visitor_id'];
                    $insertValues = ['?'];
                    $baseValues = [$visitorId];
                    if (in_array('title', $photoColumns, true)) {
                        $insertColumns[] = 'title'; $insertValues[] = '?';
                    }
                    if (in_array('visitor_name', $photoColumns, true)) {
                        $insertColumns[] = 'visitor_name'; $insertValues[] = '?';
                    }
                    $insertColumns[] = 'image_name'; $insertValues[] = '?';
                    $insertColumns[] = 'status'; $insertValues[] = "'pending'";
                    if (in_array('consent_given', $photoColumns, true)) {
                        $insertColumns[] = 'consent_given'; $insertValues[] = '1';
                    }
                    if (in_array('consent_at', $photoColumns, true)) {
                        $insertColumns[] = 'consent_at'; $insertValues[] = 'NOW()';
                    }
                    $insertSql = 'INSERT INTO photos (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', $insertValues) . ')';
                    $insert = $pdo->prepare($insertSql);

                    foreach ($filesToSave as $file) {
                        $safeName = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                        $destination = $uploadDir . $safeName;
                        if (!move_uploaded_file($file['tmp'], $destination)) {
                            throw new RuntimeException('Could not save a photo. Check uploads folder permissions.');
                        }
                        $savedPaths[] = $destination;
                        $values = $baseValues;
                        if (in_array('title', $photoColumns, true)) {
                            $title = text_substr((string)$file['title'], 0, 100);
                            $values[] = $title !== '' ? $title : 'Visitor photo';
                        }
                        if (in_array('visitor_name', $photoColumns, true)) $values[] = $nameValue;
                        $values[] = $safeName;
                        $insert->execute($values);
                    }
                    $pdo->commit();
                    $success = count($filesToSave) . ' photo(s) uploaded successfully. They will appear in the public slideshow after admin approval.';
                    $nameValue = '';
                    $codeValue = '';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    foreach ($savedPaths as $path) if (is_file($path)) @unlink($path);
                    throw $e;
                }
            }
        } catch (Throwable $e) {
            error_log('Visitor Photo Slideshow upload error: ' . $e->getMessage());
            $visitorCodeToShow = '';
            $errors[] = 'Upload could not be completed. Check the visitors/photos table columns and uploads folder permissions.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Photos | Visitor Photo Slideshow</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow</a>
    <nav class="main-nav">
        <a href="index.php">Home</a><a href="slideshow.php">Slideshow</a>
        <a class="active" href="upload.php">Share Photos</a><a class="nav-admin" href="login.php">Admin</a>
    </nav>
</header>
<main class="form-page">
    <div class="container narrow-container">
        <a class="back-link" href="index.php">← Back to home</a>
        <div class="form-intro">
            <p class="eyebrow">Your moment matters</p>
            <h1>Share your photos</h1>
            <p>Enter your name and select up to 10 photos. Each photo can be up to 5 MB.</p>
        </div>
        <?php if ($success): ?>
            <div class="alert success"><?= e($success) ?></div>
            <?php if ($visitorCodeToShow): ?>
                <div class="notice-box code-box">
                    <strong>Your visitor identification code</strong>
                    <p class="visitor-code"><?= e($visitorCodeToShow) ?></p>
                    <p>Save this code safely. You will need it with your name when uploading photos next time.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert error"><strong>Please fix the following:</strong>
                <ul><?php foreach ($errors as $error): ?><li><?= $error ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form class="form-card" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="visitor_name">Your name <span class="required">*</span></label>
            <input id="visitor_name" name="visitor_name" type="text" maxlength="80" value="<?= e($nameValue) ?>" required>
            <label for="visitor_code">Existing visitor code <span class="optional">(leave blank if you are new)</span></label>
            <input id="visitor_code" name="visitor_code" type="text" maxlength="100" value="<?= e($codeValue) ?>" autocomplete="off">
            <label for="photos">Choose photos <span class="required">*</span></label>
            <input class="file-input" id="photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple required>
            <p class="field-help">Accepted: JPG, JPEG, PNG, WEBP · Maximum 5 MB per photo · Up to 10 photos per submission.</p>
            <div class="notice-box"><strong>Photo privacy information</strong>
                <p>Your photos are private while pending. An administrator reviews them before publication. Only photos you consent to share and that an administrator approves can appear on the public website and slideshow. Do not upload photos of others unless you have their permission. Contact the site administrator if you want a photo removed.</p>
            </div>
            <label class="consent-row" style="display:flex;gap:10px;align-items:flex-start;margin:16px 0"><input type="checkbox" name="public_consent" value="1" required style="width:auto;margin-top:4px"><span>I give permission for the photos I upload to be displayed publicly on the website and slideshow after administrator approval. I understand I can contact the administrator to request removal.</span></label>
            <button class="button button-primary button-full" type="submit">Upload photos →</button>
        </form>
    </div>
</main>
<footer class="site-footer"><div class="container footer-inner">
    <a class="brand brand-footer" href="index.php"><span class="brand-mark">V</span> Visitor Photo Slideshow</a>
    <p>Made for moments worth remembering.</p><span>© <?= date('Y') ?> Visitor Photo Slideshow</span>
</div></footer>
</body>
</html>
