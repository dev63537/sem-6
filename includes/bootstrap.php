<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

date_default_timezone_set('Asia/Kolkata');
header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; frame-src https://maps.google.com https://www.google.com; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_name('krishna_session');

try {
    if (!session_start()) {
        throw new RuntimeException('PHP session storage is unavailable.');
    }
    $config = require __DIR__ . '/../config/config.php';
    $db = connectDatabase($config);
    $studio = $db->query('SELECT name,value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    if (!isset($studio['studio_name'], $studio['phone'], $studio['tagline'])) {
        throw new RuntimeException('Required studio settings are missing.');
    }
} catch (Throwable $error) {
    error_log('Studio database unavailable (' . $error::class . ').');
    http_response_code(503);
    exit('<!doctype html><html lang="en"><meta charset="utf-8"><title>Studio unavailable</title><main><h1>Studio website temporarily unavailable</h1><p>Please try again shortly.</p></main></html>');
}

if (in_array($_GET['lang'] ?? null, ['en','gu'], true)) {
    $_SESSION['language'] = $_GET['lang'];
}
$lang = $_SESSION['language'] ?? (($studio['default_language'] ?? 'en') === 'gu' ? 'gu' : 'en');
$wa = whatsappLink($studio['whatsapp'], text('Hello Krishna Wedding Studio! I’d like to enquire about a shoot.', 'નમસ્તે કૃષ્ણા વેડિંગ સ્ટુડિયો! ફોટોશૂટ વિશે માહિતી જોઈએ છે.'));
$phone = preg_replace('/[^+0-9]/', '', $studio['phone']);
$locationQuery = ($studio['map_query'] ?? '') ?: $studio['address'];
$map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($locationQuery);
