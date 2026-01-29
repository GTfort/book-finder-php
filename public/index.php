<?php
// Turn on error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Load configuration
require_once __DIR__ . '/../api/config.php';

// Simple router
$request = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($request, PHP_URL_PATH);

// Remove trailing slash
$path = rtrim($path, '/');

// Route handling
switch ($path) {
    case '':
    case '/':
    case '/index':
        require_once __DIR__ . '/views/main.php';
        break;
    case '/search':
        // Handle search API
        require_once __DIR__ . '/../api/books.php';
        break;
    case '/book':
        // Handle single book API
        if (isset($_GET['id'])) {
            require_once __DIR__ . '/../api/books.php';
        } else {
            require_once __DIR__ . '/views/main.php';
        }
        break;
    default:
        // Check if it's a static file
        $file = __DIR__ . $path;
        if (file_exists($file) && !is_dir($file)) {
            return false; // Let server handle static files
        } else {
            http_response_code(404);
            require_once __DIR__ . '/views/404.php';
        }
        break;
}
