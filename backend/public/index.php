<?php
// Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $env = parse_ini_file(__DIR__ . '/../.env');
    foreach ($env as $key => $value) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
    }
}

// Set error reporting for development
if (getenv('APP_ENV') !== 'production') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Set default timezone
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Jakarta');

// Load configurations
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/jwt.php';
require_once __DIR__ . '/../app/config/constants.php';

// Define JWT config constant
define('JWT_CONFIG', require __DIR__ . '/../app/config/jwt.php');

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle CORS preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    $allowedOrigin = getenv('FRONTEND_URL') ?: '*';
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 86400');
    exit;
}

// Set CORS headers
$allowedOrigin = getenv('FRONTEND_URL') ?: '*';
header('Access-Control-Allow-Origin: ' . $allowedOrigin);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Route the request
require_once __DIR__ . '/../routes/api.php';
