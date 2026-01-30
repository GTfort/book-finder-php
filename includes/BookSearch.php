<?php

/**
 * BookSearch Class
 * Handles searching for books using Google Books API
 */

class BookSearch
{
    private $api_key;
    private $api_url;

    public function __construct($api_key, $api_url)
    {
        $this->api_key = $api_key;
        $this->api_url = $api_url;
    }

    /**
     * Search for books
     */
    public function search($query, $page = 1, $limit = RESULTS_PER_PAGE)
    {
        $start_time = microtime(true);

        // Validate parameters
        if (empty($query)) {
            return $this->create_error_response('Search query is required');
        }

        $page = max(1, intval($page));
        $limit = min(max(1, intval($limit)), MAX_RESULTS);
        $start_index = ($page - 1) * $limit;

        // Build API URL
        $params = [
            'q' => urlencode($query),
            'maxResults' => $limit,
            'startIndex' => $start_index,
            'key' => $this->api_key
        ];

        $api_url = $this->api_url . '?' . http_build_query($params);

        // Make API request
        $response = $this->make_api_request($api_url);

        if (!$response['success']) {
            return $response;
        }

        $data = $response['data'];

        // Process results
        $books = [];
        if (isset($data->items)) {
            foreach ($data->items as $item) {
                $books[] = $this->process_book_item($item);
            }
        }

        $end_time = microtime(true);
        $search_time = round(($end_time - $start_time) * 1000, 2); // Convert to milliseconds

        // Return formatted response
        return [
            'success' => true,
            'total_items' => $data->totalItems ?? 0,
            'books' => $books,
            'page' => $page,
            'limit' => $limit,
            'query' => $query,
            'search_time' => $search_time,
            'has_next_page' => ($start_index + $limit) < ($data->totalItems ?? 0)
        ];
    }

    /**
     * Get book by ID
     */
    public function get_book_by_id($book_id)
    {
        $api_url = $this->api_url . '/' . urlencode($book_id) . '?key=' . $this->api_key;

        $response = $this->make_api_request($api_url);

        if (!$response['success']) {
            return $response;
        }

        $data = $response['data'];
        $book = $this->process_book_item($data);

        return [
            'success' => true,
            'book' => $book
        ];
    }

    /**
     * Make API request using cURL
     */
    private function make_api_request($url)
    {
        // Initialize cURL
        $ch = curl_init();

        // Set cURL options
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'BookFinderApp/1.0 (+https://github.com/book-finder-app)',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ]
        ]);

        // Execute request
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        // Handle errors
        if ($error) {
            return $this->create_error_response('cURL Error: ' . $error);
        }

        if ($http_code !== 200) {
            return $this->create_error_response('API returned HTTP ' . $http_code);
        }

        // Parse JSON response
        $data = json_decode($response);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->create_error_response('Invalid JSON response: ' . json_last_error_msg());
        }

        // Check for API errors
        if (isset($data->error)) {
            return $this->create_error_response('Google Books API Error: ' . $data->error->message);
        }

        return [
            'success' => true,
            'data' => $data
        ];
    }

    /**
     * Process book item from API response
     */
    private function process_book_item($item)
    {
        $volume_info = $item->volumeInfo ?? $item;
        $id = $item->id ?? 'unknown';

        // Extract ISBN
        $isbn = null;
        if (isset($volume_info->industryIdentifiers)) {
            foreach ($volume_info->industryIdentifiers as $identifier) {
                if ($identifier->type === 'ISBN_13') {
                    $isbn = $identifier->identifier;
                    break;
                } elseif ($identifier->type === 'ISBN_10' && !$isbn) {
                    $isbn = $identifier->identifier;
                }
            }
        }

        // Process authors
        $authors = $volume_info->authors ?? ['Unknown Author'];
        if (is_array($authors)) {
            $authors = array_slice($authors, 0, 3); // Limit to 3 authors
        }

        // Process categories
        $categories = $volume_info->categories ?? ['Uncategorized'];
        if (is_string($categories)) {
            $categories = [$categories];
        }
        $categories = array_slice($categories, 0, 3); // Limit to 3 categories

        // Get thumbnail image
        $thumbnail = 'https://via.placeholder.com/128x192?text=No+Image';
        if (isset($volume_info->imageLinks)) {
            if (isset($volume_info->imageLinks->thumbnail)) {
                $thumbnail = $volume_info->imageLinks->thumbnail;
            } elseif (isset($volume_info->imageLinks->smallThumbnail)) {
                $thumbnail = $volume_info->imageLinks->smallThumbnail;
            }
        }

        // Clean description
        $description = $volume_info->description ?? 'No description available.';
        $description = strip_tags($description);
        $description = truncate_text($description, 300);

        return [
            'id' => $id,
            'title' => $volume_info->title ?? 'Unknown Title',
            'authors' => $authors,
            'published_date' => format_date($volume_info->publishedDate ?? 'Unknown'),
            'description' => $description,
            'full_description' => $volume_info->description ?? $description,
            'thumbnail' => $thumbnail,
            'preview_link' => $volume_info->previewLink ?? "https://books.google.com/books?id=$id",
            'info_link' => $volume_info->infoLink ?? "https://books.google.com/books?id=$id",
            'page_count' => $volume_info->pageCount ?? null,
            'categories' => $categories,
            'average_rating' => $volume_info->averageRating ?? 0,
            'ratings_count' => $volume_info->ratingsCount ?? 0,
            'publisher' => $volume_info->publisher ?? 'Unknown',
            'language' => $volume_info->language ?? 'en',
            'isbn' => $isbn,
            'maturity_rating' => $volume_info->maturityRating ?? 'NOT_MATURE'
        ];
    }

    /**
     * Create error response
     */
    private function create_error_response($message)
    {
        return [
            'success' => false,
            'error' => $message
        ];
    }
}
