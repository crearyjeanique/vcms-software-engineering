<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}

require_once __DIR__ . '/config/config/db.php';

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Connected to database successfully.\n";
    echo "Tables found: " . implode(', ', $tables) . "\n";
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
