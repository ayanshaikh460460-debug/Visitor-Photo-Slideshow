<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$checks = [];
$checks['database schema defines required tables'] = (function () use ($root): bool {
    $sql = file_get_contents($root . '/database.sql');
    return str_contains($sql, 'CREATE TABLE IF NOT EXISTS visitors')
        && str_contains($sql, 'CREATE TABLE IF NOT EXISTS photos')
        && str_contains($sql, 'CREATE TABLE IF NOT EXISTS admins');
})();
$checks['admin joins use actual visitors primary key'] = (function () use ($root): bool {
    $php = file_get_contents($root . '/admin.php');
    return str_contains($php, '$visitorPk = visitor_pk_column($pdo);')
        && substr_count($php, 'v.{$visitorPk} = p.visitor_id') >= 3
        && str_contains($php, 'v.{$visitorPk} AS id');
})();
$checks['slideshow filters approval and consent'] = (function () use ($root): bool {
    $php = file_get_contents($root . '/slideshow.php');
    return str_contains($php, "status = 'approved'") && str_contains($php, 'consent_given = 1');
})();
$checks['upload has limits and server-side image checks'] = (function () use ($root): bool {
    $php = file_get_contents($root . '/upload.php');
    return str_contains($php, '5 * 1024 * 1024') && str_contains($php, 'count($names) > 10')
        && str_contains($php, 'new finfo(FILEINFO_MIME_TYPE)') && str_contains($php, 'getimagesize($tmp)');
})();
$checks['admin state-changing forms use CSRF'] = (function () use ($root): bool {
    $php = file_get_contents($root . '/admin.php');
    return str_contains($php, 'verify_csrf();') && str_contains($php, 'name="csrf_token"');
})();
$checks['no JavaScript files or script tags'] = (function () use ($root): bool {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR)) continue;
        if (strtolower($file->getExtension()) === 'js') return false;
        if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR)) continue;
        if (in_array(strtolower($file->getExtension()), ['php', 'html'], true)
            && preg_match('/<script\b/i', file_get_contents($file->getPathname()))) return false;
    }
    return true;
})();
$failed = 0;
foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' checks; ' . $failed . ' failures.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
