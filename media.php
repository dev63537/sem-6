<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
$filename = input($_GET, 'file');
if (!preg_match('~^[a-f0-9]{32}\.(jpg|png|webp)$~D', $filename)) {
    http_response_code(404);
    exit;
}
$path = __DIR__ . '/uploads/' . $filename;
$public = query($db, 'SELECT 1 FROM gallery_images i JOIN gallery_albums a ON a.id=i.album_id WHERE i.file_path=? AND a.is_published=1 UNION SELECT 1 FROM services WHERE image_path=? AND is_active=1 UNION SELECT 1 FROM settings WHERE name IN (\'logo_path\',\'hero_image\') AND value=? LIMIT 1', [$filename, $filename, $filename])->fetchColumn();
if (!is_file($path) || (!$public && empty($_SESSION['admin']))) {
    http_response_code(404);
    exit;
}
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($path, PATHINFO_EXTENSION)];
session_write_close();
header('Content-Type: ' . $mime);
header('Cache-Control: private, no-cache');
header('Content-Length: ' . filesize($path));
readfile($path);
