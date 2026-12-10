<?php
declare(strict_types=1);

$localPath = __DIR__ . '/local.php';
$local = is_file($localPath) ? require $localPath : [];

return $local + [
    'db_host' => getenv('KRISHNA_DB_HOST') ?: 'localhost',
    'db_port' => getenv('KRISHNA_DB_PORT') ?: '3306',
    'db_socket' => getenv('KRISHNA_DB_SOCKET') ?: '',
    'db_name' => getenv('KRISHNA_DB_NAME') ?: 'krishna_wedding_studio',
    'db_user' => getenv('KRISHNA_DB_USER') ?: '',
    'db_password' => getenv('KRISHNA_DB_PASSWORD') ?: '',
    'setup_token' => getenv('KRISHNA_SETUP_TOKEN') ?: '',
    'mail_from' => getenv('KRISHNA_MAIL_FROM') ?: '',
];
