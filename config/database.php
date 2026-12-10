<?php
declare(strict_types=1);

function connectDatabase(array $config): PDO
{
    if ($config['db_user'] === '') {
        throw new RuntimeException('Database username is missing.');
    }
    $server = $config['db_socket'] !== ''
        ? 'unix_socket=' . $config['db_socket']
        : 'host=' . $config['db_host'] . ';port=' . $config['db_port'];
    $dsn = "mysql:{$server};dbname={$config['db_name']};charset=utf8mb4";

    return new PDO($dsn, $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
