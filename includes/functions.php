<?php

/**
 * Helper functions for Book Finder App
 */

/**
 * Sanitize input data
 */
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate search query
 */
function validate_search_query($query)
{
    $query = sanitize_input($query);

    if (empty($query)) {
        return ['valid' => false, 'error' => 'Search query is required'];
    }

    if (strlen($query) < 2) {
        return ['valid' => false, 'error' => 'Search query must be at least 2 characters'];
    }

    if (strlen($query) > 200) {
        return ['valid' => false, 'error' => 'Search query is too long'];
    }

    return ['valid' => true, 'query' => $query];
}

/**
 * Format API response
 */
function format_response($success, $data = null, $error = null, $meta = [])
{
    $response = [
        'success' => $success,
        'timestamp' => time(),
        'meta' => $meta
    ];

    if ($success) {
        $response['data'] = $data;
    } else {
        $response['error'] = $error;
    }

    return $response;
}

/**
 * Send JSON response
 */
function send_json_response($response, $status_code = 200)
{
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Log search query (for analytics)
 */
function log_search_query($query, $results_count)
{
    $log_file = __DIR__ . '/../logs/searches.log';
    $log_entry = sprintf(
        "[%s] Query: %s | Results: %d | IP: %s\n",
        date('Y-m-d H:i:s'),
        $query,
        $results_count,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    );

    // Create logs directory if it doesn't exist
    if (!is_dir(dirname($log_file))) {
        mkdir(dirname($log_file), 0755, true);
    }

    // Append to log file
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Get client IP address
 */
function get_client_ip()
{
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];

    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER)) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
    }

    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * Rate limiting function
 */
function check_rate_limit($limit = 10, $period = 60)
{
    $ip = get_client_ip();
    $key = 'rate_limit_' . md5($ip);

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [
            'count' => 1,
            'reset_time' => time() + $period
        ];
        return true;
    }

    if (time() > $_SESSION[$key]['reset_time']) {
        $_SESSION[$key] = [
            'count' => 1,
            'reset_time' => time() + $period
        ];
        return true;
    }

    if ($_SESSION[$key]['count'] >= $limit) {
        return false;
    }

    $_SESSION[$key]['count']++;
    return true;
}

/**
 * Format date
 */
function format_date($date_string)
{
    if (!$date_string || $date_string === 'Unknown') {
        return 'Unknown';
    }

    try {
        $date = new DateTime($date_string);
        return $date->format('F j, Y');
    } catch (Exception $e) {
        return $date_string;
    }
}

/**
 * Truncate text
 */
function truncate_text($text, $length = 200)
{
    if (strlen($text) <= $length) {
        return $text;
    }

    $truncated = substr($text, 0, $length);
    $last_space = strrpos($truncated, ' ');

    if ($last_space !== false) {
        $truncated = substr($truncated, 0, $last_space);
    }

    return $truncated . '...';
}
