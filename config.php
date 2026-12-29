<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('IWASH_DB_HOST', getenv('IWASH_DB_HOST') ?: '127.0.0.1');
define('IWASH_DB_NAME', getenv('IWASH_DB_NAME') ?: 'iwash');
define('IWASH_DB_USER', getenv('IWASH_DB_USER') ?: 'root');
define('IWASH_DB_PASS', getenv('IWASH_DB_PASS') ?: '');

function iwash_pdo(bool $withDatabase = true): PDO
{
    $database = $withDatabase ? ';dbname=' . IWASH_DB_NAME : '';
    $pdo = new PDO(
        'mysql:host=' . IWASH_DB_HOST . $database . ';charset=utf8mb4',
        IWASH_DB_USER,
        IWASH_DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
