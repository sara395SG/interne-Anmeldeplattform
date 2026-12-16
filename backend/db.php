
<?php

$config = require __DIR__ . '/../config.php';

$dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_password'],
        $options
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Die Datenbankverbindung konnte nicht hergestellt werden.');
}
