<?php
define('DB_SERVER', '127.0.0.1');   // use localhost or 127.0.0.1
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'pos_customer_db');

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Connected successfully"; // test line
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>
