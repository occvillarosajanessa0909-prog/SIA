<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

function config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.local.php';
        if (!is_file($file)) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Missing config.local.php. Copy config.local.example.php first.']);
            exit;
        }
        $config = require $file;
    }
    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c   = config();
        $pdo = new PDO(
            "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}