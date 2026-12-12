document.addEventListener('DOMContentLoaded', function () {
    const page = document.getElementById('book-search');
    if (!page) return;

    const baseUrl = page.dataset.baseUrl;
    const form = document.getElementById('book-search-form');
    const keywordInput = document.getElementById('book-keyword');
    const searchBy = document.getElementById('search-by');
    const results = document.getElementById('search-results');
    const countText = document.getElementById('search-result-count');
    const emptyState = document.getElementById('search-empty');
    const loading = document.getElementById('search-loading');
    const clearButton = document.getElementById('clear-search');
    const emptyClearButton = document.getElementById('empty-clear-search');

    let debounceTimer;
    let activeRequest = null;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;', '<': '&lt;', '>': '&gt;',
                '"': '&quot;', "'": '&#039;'
            }[character];
        });
    }

    function renderBooks(books) {
        results.innerHTML = books.map(function (book) {
            const image = book.book_image
                ? baseUrl + String(book.book_image).replace(/^\/+/, '')
                : baseUrl + 'assets/images/books/book-placeholder.svg';
            const detailsUrl = baseUrl + 'modules/book_catalogue/book_details.php?id=' +
                encodeURIComponent(book.book_id);
            const stock = Number(book.stock_quantity) > 0
                ? '<span class="stock-status in-stock">In Stock</span>'
                : '<span class="stock-status out-of-stock">Out of Stock</span>';

            return `
                <article class="book-card search-book-card">
                    <a class="book-cover-link" href="${detailsUrl}">
                        <div class="book-cover">
                            <img class="book-image" src="${escapeHtml(image)}"
                                 alt="Cover of ${escapeHtml(book.title)}"
                                 onerror="this.onerror=null;this.src='${baseUrl}assets/images/books/book-placeholder.svg';">
                        </div>
                    </a>
                    <div class="book-card-content">
                        <span class="book-category">${escapeHtml(book.category || 'Uncategorised')}</span>
                        <h3><a href="${detailsUrl}">${escapeHtml(book.title)}</a></h3>
                        <p class="book-author">by ${escapeHtml(book.author)}</p>
                        <div class="book-card-bottom">
                            <span class="book-price">RM ${Number(book.price).toFixed(2)}</span>
                            ${stock}
                        </div>
                        <a href="${detailsUrl}" class="book-details-button">View Details</a>
                    </div>
                </article>`;
        }).join('');

        const total = books.length;
        countText.textContent = total + (total === 1 ? ' book found' : ' books found');
        emptyState.hidden = total !== 0;
        results.hidden = total === 0;
    }

    async function performSearch(updateAddress) {
        const keyword = keywordInput.value.trim();
        const type = searchBy.value;

        if (activeRequest) activeRequest.abort();
        activeRequest = new AbortController();

        loading.hidden = false;

        try {
            const params = new URLSearchParams({
                keyword: keyword,
                search_by: type
            });

            const response = await fetch(
                baseUrl + 'modules/book_search/search_api.php?' + params.toString(),
                { headers: { 'Accept': 'application/json' }, signal: activeRequest.signal }
            );

            if (!response.ok) throw new Error('Search request failed');

            const data = await response.json();
            if (!data.success) throw new Error(data.message || 'Search failed');

            renderBooks(data.books);

            if (updateAddress) {
                const url = new URL(window.location.href);
                url.searchParams.set('keyword', keyword);
                url.searchParams.set('search_by', type);
                window.history.replaceState({}, '', url);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                countText.textContent = 'Search is temporarily unavailable. Please try again.';
            }
        } finally {
            loading.hidden = true;
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        performSearch(true);
    });

    keywordInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            performSearch(true);
        }, 300);
    });

    searchBy.addEventListener('change', function () {
        performSearch(true);
    });

    function clearSearch() {
        keywordInput.value = '';
        searchBy.value = 'all';
        performSearch(true);
        keywordInput.focus();
    }

    clearButton.addEventListener('click', clearSearch);
    emptyClearButton.addEventListener('click', clearSearch);

    // The initial page is rendered by PHP; this updates it if URL parameters were supplied.
    if (keywordInput.value.trim() !== '') {
        performSearch(false);
    }
});
