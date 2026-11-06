<?php
// Copy this file to config/db.php and change the values for your machine / hosting.
// config/db.php is in .gitignore, so never commit real passwords.
define('BASE_URL', '/studycircle');   // local XAMPP: '/studycircle' | hosting root: ''

$DB_HOST = 'localhost';
$DB_NAME = 'studycircle';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Database connection failed.');
}
