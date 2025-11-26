// Customers Page JavaScript

// Customer Details Modal
function showCustomerDetails(userId) {
    fetch(`get_customer_details.php?user_id=${userId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('customerDetailsContent').innerHTML = html;
            showModal('customerDetailsModal');
        })
        .catch(error => {
            console.error('Error loading customer details:', error);
            showNotification('Error loading customer details', 'danger');
        });
}

// Bulk Actions
function performBulkAction() {
    const action = document.getElementById('bulkAction').value;
    const checkboxes = document.querySelectorAll('input[name="selected_users[]"]:checked');
    
    if (!action) {
        showNotification('Please select an action', 'warning');
        return;
    }
    
    if (checkboxes.length === 0) {
        showNotification('Please select at least one customer', 'warning');
        return;
    }
    
    const userIds = Array.from(checkboxes).map(cb => cb.value);
    
    if (confirm(`Are you sure you want to ${action} ${userIds.length} customer(s)?`)) {
        const formData = new FormData();
        formData.append('action', action);
        userIds.forEach(id => formData.append('selected_users[]', id));
        
        fetch('bulk_edit_safe.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showNotification(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Bulk action failed:', error);
            showNotification('Bulk action failed', 'danger');
        });
    }
}

// Select All Checkbox
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('input[name="selected_users[]"]');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
    
    updateBulkActionButton();
}

// Update bulk action button state
function updateBulkActionButton() {
    const checkboxes = document.querySelectorAll('input[name="selected_users[]"]:checked');
    const bulkButton = document.getElementById('bulkActionBtn');
    
    if (bulkButton) {
        bulkButton.disabled = checkboxes.length === 0;
    }
}

// Search functionality
function performSearch() {
    const searchTerm = document.getElementById('searchInput').value;
    if (searchTerm.length >= 2 || searchTerm.length === 0) {
        window.location.href = `customers.php?search=${encodeURIComponent(searchTerm)}`;
    }
}

// Quick Edit Customer
function quickEditCustomer(userId) {
    fetch(`quick_customer_edit.php?user_id=${userId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('quickEditContent').innerHTML = html;
            showModal('quickEditModal');
        })
        .catch(error => {
            console.error('Error loading quick edit:', error);
            showNotification('Error loading customer data', 'danger');
        });
}

// Save Quick Edit
function saveQuickEdit() {
    const form = document.getElementById('quickEditForm');
    if (!validateForm('quickEditForm')) {
        showNotification('Please fill in all required fields', 'warning');
        return;
    }
    
    const formData = new FormData(form);
    
    fetch('quick_customer_edit.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            hideModal('quickEditModal');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.message, 'danger');
        }
    })
    .catch(error => {
        console.error('Save failed:', error);
        showNotification('Save failed', 'danger');
    });
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners to checkboxes
    const checkboxes = document.querySelectorAll('input[name="selected_users[]"]');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateBulkActionButton);
    });
    
    // Search on Enter key
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
    }
    
    // Initialize bulk action button state
    updateBulkActionButton();
});

// Export functions
window.showCustomerDetails = showCustomerDetails;
window.performBulkAction = performBulkAction;
window.toggleSelectAll = toggleSelectAll;
window.performSearch = performSearch;
window.quickEditCustomer = quickEditCustomer;
window.saveQuickEdit = saveQuickEdit;