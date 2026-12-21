<?php
// One connection file. Every controller and page requires it, and gets $pdo.
$dsn  = "mysql:host=localhost;dbname=donorconnect;charset=utf8mb4";
$user = "root";     // XAMPP default
$pass = "";         // XAMPP default: no password

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // real prepared statements: the SQL and the values go to MySQL separately
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Connection failed.");
}
?>
