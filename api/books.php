<?php

/**
 * Books API Endpoint
 * Handles book search requests
 */

require_once __DIR__ . '/config.php';

// Check rate limiting (10 requests per minute)
if (!check_rate_limit(10, 60)) {
    $response = format_response(false, null, 'Rate limit exceeded. Please try again in a minute.');
    send_json_response($response, 429);
    exit();
}

// Initialize BookSearch
$book_search = new BookSearch(GOOGLE_BOOKS_API_KEY, GOOGLE_BOOKS_API_URL);

// Determine request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'search';
$book_id = $_GET['id'] ?? null;

// Handle request based on method and action
switch ($method) {
    case 'GET':
        handle_get_request($book_search, $action, $book_id);
        break;

    case 'POST':
        handle_post_request($book_search);
        break;

    default:
        $response = format_response(false, null, 'Method not allowed');
        send_json_response($response, 405);
        break;
}

/**
 * Handle GET requests
 */
function handle_get_request($book_search, $action, $book_id)
{
    switch ($action) {
        case 'search':
            handle_search($book_search);
            break;

        case 'book':
            if ($book_id) {
                handle_get_book($book_search, $book_id);
            } else {
                $response = format_response(false, null, 'Book ID is required');
                send_json_response($response, 400);
            }
            break;

        default:
            $response = format_response(false, null, 'Invalid action');
            send_json_response($response, 400);
            break;
    }
}

/**
 * Handle search request
 */
function handle_search($book_search)
{
    // Get search parameters
    $query = $_GET['q'] ?? '';
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? RESULTS_PER_PAGE);

    // Validate search query
    $validation = validate_search_query($query);
    if (!$validation['valid']) {
        $response = format_response(false, null, $validation['error']);
        send_json_response($response, 400);
        return;
    }

    // Perform search
    $result = $book_search->search($validation['query'], $page, $limit);

    if ($result['success']) {
        // Log successful search
        log_search_query($validation['query'], $result['total_items']);

        // Prepare meta information
        $meta = [
            'query' => $validation['query'],
            'page' => $page,
            'limit' => $limit,
            'total_items' => $result['total_items'],
            'search_time_ms' => $result['search_time'],
            'has_next_page' => $result['has_next_page'],
            'timestamp' => date('c')
        ];

        $response = format_response(true, [
            'books' => $result['books'],
            'pagination' => [
                'current_page' => $page,
                'total_items' => $result['total_items'],
                'items_per_page' => $limit,
                'total_pages' => ceil($result['total_items'] / $limit)
            ]
        ], null, $meta);

        send_json_response($response);
    } else {
        $response = format_response(false, null, $result['error']);
        send_json_response($response, 500);
    }
}

/**
 * Handle get book by ID
 */
function handle_get_book($book_search, $book_id)
{
    $result = $book_search->get_book_by_id($book_id);

    if ($result['success']) {
        $meta = [
            'book_id' => $book_id,
            'timestamp' => date('c')
        ];

        $response = format_response(true, $result['book'], null, $meta);
        send_json_response($response);
    } else {
        $response = format_response(false, null, $result['error']);
        send_json_response($response, 404);
    }
}

/**
 * Handle POST requests (for future features like favorites)
 */
function handle_post_request($book_search)
{
    $action = $_POST['action'] ?? '';
    $data = json_decode(file_get_contents('php://input'), true);

    switch ($action) {
        case 'save_favorite':
            // Future feature: Save favorite book
            $response = format_response(false, null, 'Feature not implemented yet');
            send_json_response($response, 501);
            break;

        default:
            $response = format_response(false, null, 'Invalid action');
            send_json_response($response, 400);
            break;
    }
}
