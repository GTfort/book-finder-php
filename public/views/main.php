<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Finder App - PHP Version</title>

    <!-- CSS -->
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto+Slab:wght@300;400;500&display=swap" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/assets/images/favicon.ico">

    <!-- Meta tags -->
    <meta name="description" content="Find books using Google Books API with PHP backend">
    <meta name="keywords" content="books, search, PHP, Google Books API">
    <meta name="author" content="Book Finder App">

    <!-- Open Graph tags for social sharing -->
    <meta property="og:title" content="Book Finder App">
    <meta property="og:description" content="Discover millions of books">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo BASE_URL; ?>">
</head>

<body>
    <div class="container">
        <header>
            <div class="header-content">
                <h1><i class="fas fa-book"></i> Book Finder <span class="php-badge">PHP</span></h1>
                <p class="subtitle">Discover millions of books from Google Books API</p>
            </div>
        </header>

        <main>
            <section class="search-section">
                <div class="search-container">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput"
                            placeholder="Search by title, author, ISBN, or keyword..."
                            autocomplete="off"
                            aria-label="Search for books">
                        <button id="searchButton" aria-label="Search">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                    <div class="search-tips">
                        <p>Try searching for:
                            <span class="tip" data-search="Harry Potter">"Harry Potter"</span>,
                            <span class="tip" data-search="Stephen King">"Stephen King"</span>,
                            <span class="tip" data-search="Python programming">"Python programming"</span>
                        </p>
                    </div>
                </div>
            </section>

            <section class="results-section">
                <div class="results-header">
                    <h2 id="resultsTitle">Search Results</h2>
                    <div class="results-stats">
                        <div class="results-count" id="resultsCount"></div>
                        <div class="search-time" id="searchTime"></div>
                    </div>
                </div>

                <div class="loading" id="loadingIndicator">
                    <div class="spinner"></div>
                    <p>Searching for books...</p>
                </div>

                <div class="books-grid" id="booksContainer">
                    <!-- Books will be dynamically inserted here -->
                </div>

                <div class="no-results" id="noResultsMessage">
                    <i class="fas fa-book-open"></i>
                    <h3>No books found</h3>
                    <p>Try a different search term</p>
                </div>

                <div class="pagination" id="pagination">
                    <!-- Pagination buttons will be dynamically inserted here -->
                </div>
            </section>
        </main>

        <footer>
            <div class="footer-content">
                <p>Book Finder App &copy; <?php echo date('Y'); ?> | Powered by Google Books API</p>
                <p class="footer-tech">
                    <span class="tech-badge">PHP <?php echo PHP_VERSION; ?></span>
                    <span class="tech-badge">Apache</span>
                </p>
                <p class="footer-links">
                    <a href="https://developers.google.com/books" target="_blank" rel="noopener noreferrer">Google Books API</a> |
                    <a href="https://github.com" target="_blank" rel="noopener noreferrer">GitHub</a> |
                    <a href="/api-info" id="apiInfoLink">API Info</a>
                </p>
            </div>
        </footer>
    </div>

    <!-- Book Details Modal -->
    <div class="modal" id="bookModal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div id="modalBookContent"></div>
        </div>
    </div>

    <!-- API Info Modal -->
    <div class="modal" id="apiModal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>API Information</h2>
            <div class="api-info">
                <p><strong>Backend:</strong> PHP <?php echo PHP_VERSION; ?></p>
                <p><strong>API Endpoint:</strong> <code>/api/books/search</code></p>
                <p><strong>Method:</strong> GET</p>
                <p><strong>Parameters:</strong></p>
                <ul>
                    <li><code>q</code>: Search query (required)</li>
                    <li><code>page</code>: Page number (optional, default: 1)</li>
                    <li><code>limit</code>: Results per page (optional, default: 12)</li>
                </ul>
                <p><strong>Example:</strong> <code>/api/books/search?q=php+programming&page=1&limit=12</code></p>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="/js/script.js"></script>

    <!-- Initialize with environment variables -->
    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
        const API_ENDPOINT = '<?php echo API_ENDPOINT; ?>';
    </script>
</body>

</html>
