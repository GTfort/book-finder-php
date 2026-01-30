/**
 * Book Finder App - JavaScript with PHP Backend
 */

document.addEventListener("DOMContentLoaded", function () {
  // DOM Elements
  const searchInput = document.getElementById("searchInput");
  const searchButton = document.getElementById("searchButton");
  const booksContainer = document.getElementById("booksContainer");
  const loadingIndicator = document.getElementById("loadingIndicator");
  const noResultsMessage = document.getElementById("noResultsMessage");
  const resultsCount = document.getElementById("resultsCount");
  const searchTime = document.getElementById("searchTime");
  const resultsTitle = document.getElementById("resultsTitle");
  const pagination = document.getElementById("pagination");
  const bookModal = document.getElementById("bookModal");
  const apiModal = document.getElementById("apiModal");
  const closeModals = document.querySelectorAll(".close-modal");
  const modalBookContent = document.getElementById("modalBookContent");
  const searchTips = document.querySelectorAll(".tip");
  const apiInfoLink = document.getElementById("apiInfoLink");

  // Configuration from PHP
  const config = {
    baseUrl: window.BASE_URL || "",
    apiEndpoint: window.API_ENDPOINT || "/api/books.php",
    resultsPerPage: 12,
  };

  // State variables
  let currentSearchQuery = "";
  let currentPage = 1;
  let totalResults = 0;
  let totalPages = 1;
  let searchStartTime = 0;

  // Event Listeners
  searchButton.addEventListener("click", performSearch);
  searchInput.addEventListener("keypress", function (e) {
    if (e.key === "Enter") {
      performSearch();
    }
  });

  // Search tips
  searchTips.forEach((tip) => {
    tip.addEventListener("click", function () {
      const searchText =
        this.getAttribute("data-search") || this.textContent.replace(/"/g, "");
      searchInput.value = searchText;
      performSearch();
    });
  });

  // Close modals
  closeModals.forEach((closeBtn) => {
    closeBtn.addEventListener("click", function () {
      bookModal.style.display = "none";
      apiModal.style.display = "none";
    });
  });

  // Close modal when clicking outside
  window.addEventListener("click", function (e) {
    if (e.target === bookModal) {
      bookModal.style.display = "none";
    }
    if (e.target === apiModal) {
      apiModal.style.display = "none";
    }
  });

  // API Info link
  if (apiInfoLink) {
    apiInfoLink.addEventListener("click", function (e) {
      e.preventDefault();
      apiModal.style.display = "flex";
    });
  }

  // Functions
  async function performSearch() {
    const query = searchInput.value.trim();

    if (!query) {
      showError("Please enter a search term");
      return;
    }

    // Reset state
    currentSearchQuery = query;
    currentPage = 1;

    // Show loading indicator
    showLoading(true);
    clearBooksContainer();
    hideNoResults();
    hidePagination();
    clearSearchStats();

    // Update results title
    resultsTitle.textContent = `Search Results for "${query}"`;

    // Start timing
    searchStartTime = performance.now();

    // Perform search
    await fetchBooks(query, 1);
  }

  async function fetchBooks(query, page) {
    try {
      // Build API URL
      const apiUrl = `${config.apiEndpoint}?action=search&q=${encodeURIComponent(query)}&page=${page}&limit=${config.resultsPerPage}`;

      // Make API request
      const response = await fetch(apiUrl, {
        headers: {
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
      });

      // Calculate search time
      const searchEndTime = performance.now();
      const searchDuration = Math.round(searchEndTime - searchStartTime);

      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }

      const data = await response.json();

      if (!data.success) {
        throw new Error(data.error || "Unknown error occurred");
      }

      // Handle no results
      if (
        !data.data.books ||
        data.data.books.length === 0 ||
        data.meta.total_items === 0
      ) {
        showNoResults();
        return;
      }

      // Update state
      totalResults = data.meta.total_items;
      totalPages = data.data.pagination.total_pages;

      // Update results count and search time
      updateResultsCount(
        data.data.books.length,
        (page - 1) * config.resultsPerPage,
      );
      updateSearchTime(searchDuration);

      // Display books
      displayBooks(data.data.books);

      // Show pagination if there are multiple pages
      if (totalPages > 1) {
        showPagination(page);
      }

      // Log search statistics to console
      console.log("Search Statistics:", {
        query: data.meta.query,
        totalResults: data.meta.total_items,
        searchTime: data.meta.search_time_ms,
        page: data.meta.page,
        timestamp: data.meta.timestamp,
      });
    } catch (error) {
      console.error("Error fetching books:", error);
      showError(`Failed to fetch books: ${error.message}`);
    } finally {
      showLoading(false);
    }
  }

  function displayBooks(books) {
    booksContainer.innerHTML = "";

    books.forEach((book) => {
      const bookCard = createBookCard(book);
      booksContainer.appendChild(bookCard);
    });

    booksContainer.style.display = "grid";
  }

  function createBookCard(book) {
    const bookCard = document.createElement("div");
    bookCard.className = "book-card";
    bookCard.setAttribute("data-book-id", book.id);

    // Format authors
    const authors = Array.isArray(book.authors)
      ? book.authors.join(", ")
      : book.authors;

    // Create rating stars
    const ratingStars = createRatingStars(book.average_rating);

    // Truncate description for card
    const shortDescription =
      book.description.length > 150
        ? book.description.substring(0, 150) + "..."
        : book.description;

    bookCard.innerHTML = `
            <div class="book-cover">
                <img src="${book.thumbnail}" alt="${book.title}"
                     onerror="this.src='https://via.placeholder.com/128x192?text=No+Image'"
                     loading="lazy">
                ${
                  book.average_rating > 0
                    ? `
                    <div class="book-rating-badge">
                        <i class="fas fa-star"></i> ${book.average_rating.toFixed(1)}
                    </div>
                `
                    : ""
                }
            </div>
            <div class="book-info">
                <h3 class="book-title">${book.title}</h3>
                <p class="book-author">${authors}</p>
                <div class="book-description">
                    <p>${shortDescription}</p>
                </div>
                <div class="book-meta">
                    <span class="meta-item">
                        <i class="far fa-calendar"></i> ${book.published_date}
                    </span>
                    ${
                      book.page_count
                        ? `
                        <span class="meta-item">
                            <i class="far fa-file"></i> ${book.page_count} pages
                        </span>
                    `
                        : ""
                    }
                </div>
                <div class="book-actions">
                    <a href="${book.preview_link}" target="_blank"
                       class="btn btn-preview" rel="noopener noreferrer">
                        <i class="fas fa-external-link-alt"></i> Preview
                    </a>
                    <button class="btn btn-details view-details"
                            data-book-id="${book.id}">
                        <i class="fas fa-info-circle"></i> Details
                    </button>
                </div>
            </div>
        `;

    // Add event listener to details button
    bookCard
      .querySelector(".view-details")
      .addEventListener("click", function () {
        const bookId = this.getAttribute("data-book-id");
        showBookDetails(bookId);
      });

    return bookCard;
  }

  async function showBookDetails(bookId) {
    try {
      showLoading(true);

      // Build API URL
      const apiUrl = `${config.apiEndpoint}?action=book&id=${encodeURIComponent(bookId)}`;

      const response = await fetch(apiUrl, {
        headers: {
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
      });

      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }

      const data = await response.json();

      if (!data.success) {
        throw new Error(data.error || "Failed to fetch book details");
      }

      displayBookModal(data.data);
    } catch (error) {
      console.error("Error fetching book details:", error);
      showError(`Failed to fetch book details: ${error.message}`);
    } finally {
      showLoading(false);
    }
  }

  function displayBookModal(book) {
    // Format authors
    const authors = Array.isArray(book.authors)
      ? book.authors.join(", ")
      : book.authors;

    // Create rating stars
    const ratingStars = createRatingStars(book.average_rating);

    // Format categories
    const categories = Array.isArray(book.categories)
      ? book.categories
          .map((cat) => `<span class="category-tag">${cat}</span>`)
          .join("")
      : "";

    modalBookContent.innerHTML = `
            <div class="modal-book">
                <div class="modal-book-cover">
                    <img src="${book.thumbnail}" alt="${book.title}"
                         onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                </div>
                <div class="modal-book-info">
                    <h2 class="modal-book-title">${book.title}</h2>
                    <h3 class="modal-book-author">${authors}</h3>

                    <div class="modal-book-rating">
                        ${ratingStars}
                        <span class="rating-count">(${book.ratings_count} ratings)</span>
                    </div>

                    ${
                      categories
                        ? `
                        <div class="modal-book-categories">
                            ${categories}
                        </div>
                    `
                        : ""
                    }

                    <div class="modal-book-description">
                        <h4>Description</h4>
                        <p>${book.full_description || book.description}</p>
                    </div>

                    <div class="modal-book-details">
                        <div class="detail-item">
                            <div class="detail-label">Published Date</div>
                            <div class="detail-value">${book.published_date}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Publisher</div>
                            <div class="detail-value">${book.publisher}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Page Count</div>
                            <div class="detail-value">${book.page_count || "N/A"}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Language</div>
                            <div class="detail-value">${book.language ? book.language.toUpperCase() : "N/A"}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">ISBN</div>
                            <div class="detail-value">${book.isbn || "N/A"}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Maturity Rating</div>
                            <div class="detail-value">${book.maturity_rating.replace("_", " ")}</div>
                        </div>
                    </div>

                    <div class="book-actions" style="margin-top: 20px;">
                        <a href="${book.preview_link}" target="_blank"
                           class="btn btn-preview" rel="noopener noreferrer">
                            <i class="fas fa-external-link-alt"></i> Preview on Google Books
                        </a>
                        <a href="${book.info_link}" target="_blank"
                           class="btn btn-details" rel="noopener noreferrer">
                            <i class="fas fa-info-circle"></i> More Info
                        </a>
                        <button class="btn btn-secondary" onclick="shareBook('${book.title}', '${book.info_link}')">
                            <i class="fas fa-share-alt"></i> Share
                        </button>
                    </div>
                </div>
            </div>
        `;

    bookModal.style.display = "flex";
  }

  function createRatingStars(rating) {
    if (!rating || rating === 0)
      return '<span class="no-rating">No ratings</span>';

    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;

    let starsHTML = "";

    // Full stars
    for (let i = 0; i < fullStars; i++) {
      starsHTML += '<i class="fas fa-star"></i>';
    }

    // Half star
    if (hasHalfStar) {
      starsHTML += '<i class="fas fa-star-half-alt"></i>';
    }

    // Empty stars
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    for (let i = 0; i < emptyStars; i++) {
      starsHTML += '<i class="far fa-star"></i>';
    }

    return starsHTML;
  }

  function showPagination(currentPageNum) {
    pagination.innerHTML = "";

    // Previous button
    const prevButton = document.createElement("button");
    prevButton.innerHTML = '<i class="fas fa-chevron-left"></i> Previous';
    prevButton.disabled = currentPageNum === 1;
    prevButton.addEventListener("click", function () {
      if (currentPageNum > 1) {
        navigateToPage(currentPageNum - 1);
      }
    });
    pagination.appendChild(prevButton);

    // Page buttons
    const maxPagesToShow = 5;
    let startPage = Math.max(
      1,
      currentPageNum - Math.floor(maxPagesToShow / 2),
    );
    let endPage = Math.min(totalPages, startPage + maxPagesToShow - 1);

    // Adjust start page if we're near the end
    if (endPage - startPage + 1 < maxPagesToShow) {
      startPage = Math.max(1, endPage - maxPagesToShow + 1);
    }

    for (let i = startPage; i <= endPage; i++) {
      const pageButton = document.createElement("button");
      pageButton.textContent = i;
      pageButton.className = i === currentPageNum ? "active" : "";
      pageButton.addEventListener("click", function () {
        navigateToPage(i);
      });
      pagination.appendChild(pageButton);
    }

    // Next button
    const nextButton = document.createElement("button");
    nextButton.innerHTML = 'Next <i class="fas fa-chevron-right"></i>';
    nextButton.disabled = currentPageNum >= totalPages;
    nextButton.addEventListener("click", function () {
      if (currentPageNum < totalPages) {
        navigateToPage(currentPageNum + 1);
      }
    });
    pagination.appendChild(nextButton);

    pagination.style.display = "flex";
  }

  async function navigateToPage(pageNum) {
    currentPage = pageNum;

    showLoading(true);
    clearBooksContainer();
    hidePagination();
    clearSearchStats();

    searchStartTime = performance.now();
    await fetchBooks(currentSearchQuery, pageNum);
  }

  // Helper functions
  function showLoading(show) {
    loadingIndicator.style.display = show ? "block" : "none";
    if (show) {
      document.body.classList.add("loading-active");
    } else {
      document.body.classList.remove("loading-active");
    }
  }

  function clearBooksContainer() {
    booksContainer.innerHTML = "";
    booksContainer.style.display = "none";
  }

  function showNoResults() {
    noResultsMessage.style.display = "block";
  }

  function hideNoResults() {
    noResultsMessage.style.display = "none";
  }

  function hidePagination() {
    pagination.style.display = "none";
  }

  function clearSearchStats() {
    resultsCount.textContent = "";
    searchTime.textContent = "";
  }

  function updateResultsCount(currentCount, startIndex) {
    const from = startIndex + 1;
    const to = startIndex + currentCount;
    resultsCount.textContent = `Showing ${from}-${to} of ${totalResults} results`;
  }

  function updateSearchTime(duration) {
    searchTime.textContent = `Search took ${duration}ms`;
  }

  function showError(message) {
    // Remove any existing error messages
    const existingError = document.querySelector(".error-message");
    if (existingError) {
      existingError.remove();
    }

    // Create error message element
    const errorEl = document.createElement("div");
    errorEl.className = "error-message";
    errorEl.innerHTML = `
            <strong><i class="fas fa-exclamation-circle"></i> Error:</strong> ${message}
            <button class="error-close" style="float: right; background: none; border: none; color: inherit; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        `;

    // Insert at the top of results section
    const resultsSection = document.querySelector(".results-section");
    resultsSection.insertBefore(errorEl, resultsSection.firstChild);

    // Add close button functionality
    errorEl
      .querySelector(".error-close")
      .addEventListener("click", function () {
        errorEl.remove();
      });

    // Remove after 10 seconds
    setTimeout(() => {
      if (errorEl.parentNode) {
        errorEl.remove();
      }
    }, 10000);
  }

  function showSuccess(message) {
    const successEl = document.createElement("div");
    successEl.className = "success-message";
    successEl.innerHTML = `
            <strong><i class="fas fa-check-circle"></i> Success:</strong> ${message}
        `;

    const resultsSection = document.querySelector(".results-section");
    resultsSection.insertBefore(successEl, resultsSection.firstChild);

    setTimeout(() => {
      if (successEl.parentNode) {
        successEl.remove();
      }
    }, 5000);
  }

  // Global function for sharing books
  window.shareBook = function (title, url) {
    if (navigator.share) {
      navigator
        .share({
          title: title,
          text: `Check out this book: ${title}`,
          url: url,
        })
        .catch(console.error);
    } else {
      // Fallback: Copy to clipboard
      navigator.clipboard
        .writeText(`${title} - ${url}`)
        .then(() => showSuccess("Link copied to clipboard!"))
        .catch((err) => showError("Failed to copy link: " + err));
    }
  };

  // Initialize with a default search
  searchInput.value = "PHP programming";
  // Uncomment to auto-search on page load
  // performSearch();

  // Add keyboard shortcuts
  document.addEventListener("keydown", function (e) {
    // Ctrl/Cmd + K to focus search
    if ((e.ctrlKey || e.metaKey) && e.key === "k") {
      e.preventDefault();
      searchInput.focus();
      searchInput.select();
    }

    // Escape to close modals
    if (e.key === "Escape") {
      bookModal.style.display = "none";
      apiModal.style.display = "none";
    }
  });

  // Add search input placeholder animation
  let placeholderIndex = 0;
  const placeholders = [
    "Search by title, author, ISBN, or keyword...",
    "Try 'Harry Potter', 'Stephen King', or 'Python programming'",
    "Find books by your favorite authors",
    "Discover new programming books",
  ];

  function animatePlaceholder() {
    searchInput.setAttribute("placeholder", placeholders[placeholderIndex]);
    placeholderIndex = (placeholderIndex + 1) % placeholders.length;
  }

  // Change placeholder every 3 seconds
  setInterval(animatePlaceholder, 3000);

  // Add input validation
  searchInput.addEventListener("input", function () {
    if (this.value.length > 200) {
      this.value = this.value.substring(0, 200);
      showError("Search query is too long (max 200 characters)");
    }
  });

  // Add debounce to search (optional)
  let searchTimeout;
  searchInput.addEventListener("input", function () {
    clearTimeout(searchTimeout);
    if (this.value.trim().length >= 3) {
      searchTimeout = setTimeout(() => {
        performSearch();
      }, 1000);
    }
  });
});
