// EurosBanks Admin Console - Main JavaScript

// Sidebar Toggle
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const isExpanded = sidebar.classList.contains('show');
    sidebar.classList.toggle('show');
    
    const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
    if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', !isExpanded);
    }
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(e) {
    if (window.innerWidth < 768 && !e.target.closest('.sidebar') && !e.target.closest('[onclick="toggleSidebar()"]')) {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.remove('show');
        const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', 'false');
        }
    }
});

// Activity Management
let activityPaused = false;

function toggleActivityPause() {
    activityPaused = !activityPaused;
    const indicator = document.getElementById('live-indicator');
    if (indicator) {
        indicator.innerHTML = activityPaused ? 
            '<i class="fas fa-pause"></i> PAUSED' : 
            '<i class="fas fa-circle" style="animation: pulse 2s infinite;"></i> LIVE';
    }
}

// Auto-refresh activity
function initActivityRefresh() {
    const activityInterval = setInterval(function() {
        if (activityPaused) return;
        
        const indicator = document.getElementById('live-indicator');
        if (indicator) indicator.style.opacity = '0.5';
        
        fetch('get_live_activities.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    const tbody = document.getElementById('activity-tbody');
                    if (tbody && data.html) {
                        tbody.innerHTML = data.html;
                        
                        tbody.querySelectorAll('tr').forEach(row => {
                            row.classList.add('activity-update');
                            setTimeout(() => row.classList.remove('activity-update'), 2000);
                        });
                    }
                } catch (jsonError) {
                    console.log('JSON parse error:', jsonError, 'Response:', text);
                }
                
                if (indicator) indicator.style.opacity = '1';
            })
            .catch(error => {
                console.log('Activity refresh failed:', error);
                if (indicator) indicator.style.opacity = '1';
            });
    }, 10000);
}

// Transfer Alert Management
let alertActive = false;

function checkTransferAlerts() {
    fetch('check_transfer_alerts.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(text => {
            try {
                const data = JSON.parse(text);
                const widget = document.getElementById('transferAlert');
                if (!widget) return;
                
                if (data.hasAlert && !alertActive) {
                    alertActive = true;
                    widget.style.display = 'flex';
                    widget.classList.add('flashing');
                    widget.title = `Transfer Alert - ${data.count} recent transfer(s)`;
                } else if (!data.hasAlert && alertActive) {
                    alertActive = false;
                    widget.classList.remove('flashing');
                    widget.style.display = 'none';
                }
            } catch (jsonError) {
                console.log('JSON parse error in transfer alerts:', jsonError, 'Response:', text);
            }
        })
        .catch(error => console.log('Transfer alert check failed:', error));
}

// Initialize transfer alerts
function initTransferAlerts() {
    setInterval(checkTransferAlerts, 5000);
    checkTransferAlerts();
    
    const alertWidget = document.getElementById('transferAlert');
    if (alertWidget) {
        alertWidget.addEventListener('click', function() {
            this.classList.remove('flashing');
            this.style.display = 'none';
            alertActive = false;
            const section = document.querySelector('.section');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }
}

// Modal Management
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }
}

function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) bsModal.hide();
    }
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

// AJAX Helper
function makeRequest(url, data = null, method = 'GET') {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    return fetch(url, options)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(text => {
            try {
                return JSON.parse(text);
            } catch (jsonError) {
                console.error('JSON parse error:', jsonError, 'Response:', text);
                throw new Error('Invalid JSON response');
            }
        })
        .catch(error => {
            console.error('Request failed:', error);
            throw error;
        });
}

// Notification System
function showNotification(message, type = 'info', duration = 3000) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, duration);
}

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize activity refresh if on dashboard
    if (document.getElementById('activity-tbody')) {
        initActivityRefresh();
    }
    
    // Initialize transfer alerts
    initTransferAlerts();
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Export functions for global use
window.toggleSidebar = toggleSidebar;
window.toggleActivityPause = toggleActivityPause;
window.showModal = showModal;
window.hideModal = hideModal;
window.validateForm = validateForm;
window.makeRequest = makeRequest;
window.showNotification = showNotification;