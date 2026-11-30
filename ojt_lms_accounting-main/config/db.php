<?php
// config/db.php

// 1. Set Philippine timezone so audit logs, rate limits, and loan due dates match local time
date_default_timezone_set('Asia/Manila');

// 2. Load Composer libraries (this gives us access to phpdotenv)
require_once __DIR__ . '/../vendor/autoload.php';

// 3. Load the .env file located one folder up (in lms-accounting/.env)
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// 4. Build the MySQL connection string (DSN) using values from .env
$host   = $_ENV['DB_HOST'];
$dbName = $_ENV['DB_NAME'];
$user   = $_ENV['DB_USER'];
$pass   = $_ENV['DB_PASS'];

$dsn = "mysql:host={$host};dbname={$dbName};charset=utf8mb4";

// 5. Open the PDO connection with strict security options
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Sync MySQL session timezone with Philippine time (+08:00)
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    // Log the real technical error privately; show a safe generic message to the user
    error_log('Database Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('System temporarily unavailable. Please check your database configuration.');
}