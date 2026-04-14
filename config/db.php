<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
$host = 'localhost';
$dbname = 'ems_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Base URL (change this if your folder name is different)
define('BASE_URL', 'http://localhost/ems/');

// Also define base path for file includes
define('BASE_PATH', dirname(__DIR__) . '/');
