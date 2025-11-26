// Enhanced Search Functionality
class SearchManager {
    constructor() {
        this.searchInput = null;
        this.searchResults = null;
        this.searchTimeout = null;
        this.init();
    }

    init() {
        this.createSearchInterface();
        this.attachEventListeners();
    }

    createSearchInterface() {
        // Find existing search input
        this.searchInput = document.querySelector('input[name="search"]');
        
        if (!this.searchInput) return;

        // Create search results container
        const searchContainer = this.searchInput.closest('.col-md-8') || this.searchInput.parentElement;
        
        this.searchResults = document.createElement('div');
        this.searchResults.className = 'search-results';
        this.searchResults.style.cssText = `
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        `;
        
        // Make search container relative
        searchContainer.style.position = 'relative';
        searchContainer.appendChild(this.searchResults);
    }

    attachEventListeners() {
        if (!this.searchInput) return;

        // Real-time search
        this.searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();
            
            clearTimeout(this.searchTimeout);
            
            if (query.length < 2) {
                this.hideResults();
                return;
            }

            this.searchTimeout = setTimeout(() => {
                this.performSearch(query);
            }, 300);
        });

        // Hide results when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-results') && e.target !== this.searchInput) {
                this.hideResults();
            }
        });

        // Handle keyboard navigation
        this.searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.hideResults();
            }
        });
    }

    async performSearch(query) {
        try {
            const response = await fetch(`search_api.php?q=${encodeURIComponent(query)}&type=customers`);
            const data = await response.json();
            
            if (data.error) {
                this.showError(data.error);
                return;
            }

            this.displayResults(data.results);
        } catch (error) {
            this.showError('Search failed. Please try again.');
        }
    }

    displayResults(results) {
        if (!results || results.length === 0) {
            this.searchResults.innerHTML = `
                <div class="p-3 text-center text-muted">
                    <i class="fas fa-search me-2"></i>No customers found
                </div>
            `;
        } else {
            this.searchResults.innerHTML = results.map(customer => `
                <div class="search-result-item p-3 border-bottom" style="cursor: pointer;" 
                     onclick="selectCustomer('${customer.id}')">
                    <div class="d-flex align-items-center">
                        <div class="user-avatar me-3" style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                            ${customer.name.charAt(0).toUpperCase()}
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">${customer.name}</div>
                            <div class="text-muted small">${customer.email}</div>
                            <div class="text-muted small">
                                <span class="badge bg-${customer.status === 'active' ? 'success' : 'secondary'} me-2">
                                    ${customer.status}
                                </span>
                                ${customer.account_type} • ${customer.account_number}
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-success">$${customer.balance}</div>
                            <div class="text-muted small">${customer.phone}</div>
                        </div>
                    </div>
                </div>
            `).join('');
        }
        
        this.showResults();
    }

    showError(message) {
        this.searchResults.innerHTML = `
            <div class="p-3 text-center text-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>${message}
            </div>
        `;
        this.showResults();
    }

    showResults() {
        this.searchResults.style.display = 'block';
    }

    hideResults() {
        this.searchResults.style.display = 'none';
    }
}

// Customer selection function
function selectCustomer(customerId) {
    // Hide search results
    const searchManager = window.searchManager;
    if (searchManager) {
        searchManager.hideResults();
    }
    
    // Navigate to customer or open edit modal
    if (typeof editCustomer === 'function') {
        editCustomer(customerId);
    } else {
        // Fallback: redirect to customers page with search
        window.location.href = `customers.php?search=${customerId}`;
    }
}

// Quick search functionality for other pages
class QuickSearch {
    static addToPage(placeholder = 'Quick search...') {
        const navbar = document.querySelector('.navbar .container-fluid');
        if (!navbar) return;

        const searchForm = document.createElement('form');
        searchForm.className = 'me-3';
        searchForm.style.position = 'relative';
        searchForm.innerHTML = `
            <div class="input-group">
                <input type="text" class="form-control form-control-sm" 
                       placeholder="${placeholder}" 
                       id="quickSearchInput"
                       style="min-width: 200px;">
                <button class="btn btn-outline-light btn-sm" type="button">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div id="quickSearchResults" class="position-absolute w-100 mt-1" style="z-index: 1050;"></div>
        `;

        // Insert before the welcome text
        const welcomeText = navbar.querySelector('.navbar-nav');
        navbar.insertBefore(searchForm, welcomeText);

        // Add search functionality
        const input = searchForm.querySelector('#quickSearchInput');
        const results = searchForm.querySelector('#quickSearchResults');
        let timeout;

        input.addEventListener('input', (e) => {
            clearTimeout(timeout);
            const query = e.target.value.trim();

            if (query.length < 2) {
                results.innerHTML = '';
                return;
            }

            timeout = setTimeout(async () => {
                try {
                    const response = await fetch(`search_api.php?q=${encodeURIComponent(query)}&type=customers`);
                    const data = await response.json();
                    
                    if (data.results && data.results.length > 0) {
                        results.innerHTML = `
                            <div class="card">
                                <div class="card-body p-0">
                                    ${data.results.slice(0, 5).map(customer => `
                                        <div class="p-2 border-bottom search-item" style="cursor: pointer;" 
                                             onclick="window.location.href='customers.php?search=${customer.id}'">
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-2" style="width: 24px; height: 24px; background: #667eea; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 10px;">
                                                    ${customer.name.charAt(0)}
                                                </div>
                                                <div>
                                                    <div class="fw-bold small">${customer.name}</div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">${customer.email}</div>
                                                </div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    } else {
                        results.innerHTML = '';
                    }
                } catch (error) {
                    results.innerHTML = '';
                }
            }, 300);
        });

        // Hide results when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#quickSearchInput') && !e.target.closest('#quickSearchResults')) {
                results.innerHTML = '';
            }
        });
    }
}

// Initialize search functionality
document.addEventListener('DOMContentLoaded', () => {
    // Initialize main search on customers page
    if (document.querySelector('input[name="search"]')) {
        window.searchManager = new SearchManager();
    }
    
    // Add quick search to all console pages
    QuickSearch.addToPage('Search customers...');
});