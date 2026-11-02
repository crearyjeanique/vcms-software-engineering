<?php

$host = 'localhost';
$db = 'vcms_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$bd;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE  => PDO::ATTR_ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES  => false,
];

try{
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    error_log ($e->getMessage());
    die("Database Connection Error: Please contact system administrator.")
}

?>