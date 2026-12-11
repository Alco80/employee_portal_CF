<?php

// Database Variables

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';

    if (class_exists('Dotenv\Dotenv')) {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->safeLoad();
    }
}

$databaseHost = $_ENV["DB_HOST"] ?? getenv("DB_HOST") ?: "127.0.0.1";
$databasePort = $_ENV["DB_PORT"] ?? getenv("DB_PORT") ?: "3306";
$databaseName = $_ENV["DB_NAME"] ?? getenv("DB_NAME") ?: "cf_login";
$databaseUsername = $_ENV["DB_USERNAME"] ?? getenv("DB_USERNAME") ?: "root";
$databasePassword = $_ENV["DB_PASSWORD"] ?? getenv("DB_PASSWORD") ?: "";


// database string

$databaseConnectionString = 
"mysql:host={$databaseHost};" .
"port={$databasePort};" .
"dbname={$databaseName};" .
"charset=utf8mb4";


try {
    $databaseConnection = new PDO (
    
    $databaseConnectionString,
    $databaseUsername,
    $databasePassword

    );

    $databaseConnection->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );


} catch (PDOException $databaseError) {
    error_log($databaseError->getMessage());

    exit("Database connection failed.");
}