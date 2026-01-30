<?php
// Configuration for Book Finder App

// Turn on error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Enable CORS (Cross-Origin Resource Sharing)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Define base URL
define('BASE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]");

// Define API endpoint
define('API_ENDPOINT', BASE_URL . '/api/books.php');

// Google Books API Configuration
define('GOOGLE_BOOKS_API_KEY', 'YOUR_GOOGLE_BOOKS_API_KEY');
define('GOOGLE_BOOKS_API_URL', 'https://www.googleapis.com/books/v1/volumes');

// Database configuration (if you want to add favorites later)
define('DB_HOST', 'localhost');
define('DB_NAME', 'book_finder');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('RESULTS_PER_PAGE', 12);
define('MAX_RESULTS', 40);
define('CACHE_DURATION', 3600); // 1 hour in seconds

// Timezone
date_default_timezone_set('UTC');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoload classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../includes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Include helper functions
require_once __DIR__ . '/../includes/functions.php';
