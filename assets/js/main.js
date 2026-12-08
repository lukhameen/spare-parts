// Main JavaScript file for SK Spare Parts System

// Format currency
function formatCurrency(amount) {
    return 'TZS ' + new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

// Show alert message
function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;

    const contentWrapper = document.querySelector('.content-wrapper');
    contentWrapper.insertBefore(alertDiv, contentWrapper.firstChild);

    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Confirm delete
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

// Print receipt
function printReceipt() {
    window.print();
}

// Product search functionality
let searchTimeout;
function searchProduct(input, resultsContainer) {
    clearTimeout(searchTimeout);

    const query = input.value.trim();

    if (query.length < 1) {
        resultsContainer.innerHTML = '';
        resultsContainer.style.display = 'none';
        return;
    }

    searchTimeout = setTimeout(() => {
        fetch(`/api/search_products.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.products.length > 0) {
                    // Determine which select function to use based on the container ID
                    const isExchangeSearch = resultsContainer.id === 'new_search_results';
                    const selectFunc = isExchangeSearch ? 'selectExchangeProduct' : 'selectProduct';

                    resultsContainer.innerHTML = data.products.map(product => {
                        // Escape single quotes in product name for onclick attribute
                        const escapedName = product.name.replace(/'/g, "\\'");
                        return `
                            <div class="search-result-item" onclick="${selectFunc}(${product.id}, '${escapedName}', ${product.sale_price}, ${product.purchase_price}, ${product.stock_quantity})">
                                <strong>${product.name}</strong><br>
                                <small>Stock: ${product.stock_quantity} | Price: TZS ${product.sale_price}</small>
                            </div>
                        `;
                    }).join('');
                    resultsContainer.style.display = 'block';
                } else {
                    resultsContainer.innerHTML = '<div class="search-result-item">No products found</div>';
                    resultsContainer.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Search error:', error);
            });
    }, 300);
}

// Select product from search
function selectProduct(id, name, salePrice, purchasePrice, stock) {
    // Check if we're on the shopping cart page (sales.php with cart)
    const isCartPage = document.getElementById('selected_product_id') !== null;

    if (isCartPage) {
        // Shopping cart version (sales.php)
        document.getElementById('selected_product_id').value = id;
        document.getElementById('selected_product_name').value = name;
        document.getElementById('selected_purchase_price').value = purchasePrice;
        document.getElementById('selected_original_price').value = salePrice;
        document.getElementById('cart_price').value = salePrice;
        document.getElementById('product_search').value = name;
        document.getElementById('stock_quantity').textContent = stock;
    } else {
        // Old single-product version (if still used elsewhere)
        document.getElementById('product_id').value = id;
        document.getElementById('product_search').value = name;
        document.getElementById('product_name').value = name;
        document.getElementById('original_sale_price').value = salePrice;
        document.getElementById('purchase_price').value = purchasePrice;
        document.getElementById('stock_quantity').textContent = stock;

        // Update selling price field to sale price by default
        if (document.getElementById('actual_sale_price')) {
            document.getElementById('actual_sale_price').value = salePrice;
        }
    }

    document.querySelector('.search-results').style.display = 'none';
}

// Calculate total for sales
function calculateSaleTotal() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const price = parseFloat(document.getElementById('actual_sale_price').value) || 0;
    const total = quantity * price;

    if (document.getElementById('total_display')) {
        document.getElementById('total_display').textContent = total.toFixed(2);
    }
}

// Search sale by ID
function searchSale() {
    const saleId = document.getElementById('sale_id').value;

    if (!saleId) {
        alert('Please enter a sale ID');
        return;
    }

    fetch(`/api/get_sale.php?id=${saleId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('original_product_id').value = data.sale.product_id;
                document.getElementById('original_product_name').value = data.sale.product_name;
                document.getElementById('original_amount').value = data.sale.total_amount;

                // Update display fields
                document.getElementById('display_product_name').textContent = data.sale.product_name || 'N/A';
                document.getElementById('display_amount').textContent = 'TZS ' + parseFloat(data.sale.total_amount).toFixed(2);

                document.getElementById('sale_info').style.display = 'block';
            } else {
                alert('Sale not found');
                document.getElementById('sale_info').style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error fetching sale information');
        });
}

// Calculate exchange difference
function calculateExchangeDifference() {
    const originalAmount = parseFloat(document.getElementById('original_amount').value) || 0;
    const newAmount = parseFloat(document.getElementById('new_amount').value) || 0;
    const difference = newAmount - originalAmount;

    if (document.getElementById('difference_display')) {
        const diffDisplay = document.getElementById('difference_display');
        diffDisplay.textContent = Math.abs(difference).toFixed(2);

        if (difference > 0) {
            diffDisplay.className = 'badge badge-danger';
            diffDisplay.textContent = 'Customer pays: TZS ' + difference.toFixed(2);
        } else if (difference < 0) {
            diffDisplay.className = 'badge badge-success';
            diffDisplay.textContent = 'Refund: TZS ' + Math.abs(difference).toFixed(2);
        } else {
            diffDisplay.className = 'badge badge-warning';
            diffDisplay.textContent = 'Equal exchange';
        }
    }
}

// Select new product for exchange
function selectExchangeProduct(id, name, salePrice, purchasePrice, stock) {
    document.getElementById('new_product_id').value = id;
    document.getElementById('new_product_search').value = name;
    document.getElementById('new_product_name').value = name;
    document.getElementById('new_amount').value = salePrice;

    document.getElementById('new_search_results').style.display = 'none';

    // Calculate exchange difference automatically
    calculateExchangeDifference();
}

// Toggle exchange fields based on return type
function toggleExchangeFields() {
    const returnType = document.getElementById('return_type').value;
    const exchangeFields = document.getElementById('exchange_fields');

    if (returnType === 'exchange_different') {
        exchangeFields.style.display = 'block';
    } else {
        exchangeFields.style.display = 'none';
        // Clear exchange fields
        document.getElementById('new_product_id').value = '';
        document.getElementById('new_product_search').value = '';
        document.getElementById('new_product_name').value = '';
        document.getElementById('new_amount').value = '';
        document.getElementById('difference_display').textContent = '';
    }
}

// Close search results when clicking outside
document.addEventListener('click', function(event) {
    const searchResults = document.querySelectorAll('.search-results');
    searchResults.forEach(results => {
        if (!results.contains(event.target) && !event.target.classList.contains('product-search-input')) {
            results.style.display = 'none';
        }
    });
});

// Initialize date inputs to today
document.addEventListener('DOMContentLoaded', function() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];

    dateInputs.forEach(input => {
        if (!input.value) {
            input.value = today;
        }
    });

    // Sidebar toggle functionality
    initSidebarToggle();
});

// Sidebar toggle for all devices (mobile, tablet, desktop)
function initSidebarToggle() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (!sidebarToggle || !sidebar) return;

    // Create overlay (only for mobile)
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    // Check if user has a saved preference
    const sidebarState = localStorage.getItem('sidebarHidden');
    if (sidebarState === 'true' && window.innerWidth > 768) {
        sidebar.classList.add('sidebar-hidden');
    }

    // Toggle sidebar
    sidebarToggle.addEventListener('click', function() {
        const isMobile = window.innerWidth <= 768;

        if (isMobile) {
            // Mobile behavior: use active class and overlay
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
        } else {
            // Desktop behavior: use sidebar-hidden class
            sidebar.classList.toggle('sidebar-hidden');
            // Save preference
            localStorage.setItem('sidebarHidden', sidebar.classList.contains('sidebar-hidden'));
        }
    });

    // Close sidebar when clicking overlay (mobile only)
    overlay.addEventListener('click', function() {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    });

    // Close sidebar when clicking a menu item on mobile
    const menuItems = sidebar.querySelectorAll('.nav-item');
    menuItems.forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            // Remove mobile classes
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        } else {
            // Remove desktop classes
            sidebar.classList.remove('sidebar-hidden');
        }
    });
}
