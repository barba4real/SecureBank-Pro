// Transactions Page JavaScript

// Token Management
function generateToken() {
    const amount = document.getElementById('tokenAmount').value;
    const purpose = document.getElementById('tokenPurpose').value;
    
    if (!amount || !purpose) {
        showNotification('Please fill in all fields', 'warning');
        return;
    }
    
    const formData = new FormData();
    formData.append('amount', amount);
    formData.append('purpose', purpose);
    
    fetch('generate_token.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Token generated successfully', 'success');
            hideModal('generateTokenModal');
            refreshTokenData();
            document.getElementById('generateTokenForm').reset();
        } else {
            showNotification(data.message || 'Failed to generate token', 'danger');
        }
    })
    .catch(error => {
        console.error('Token generation failed:', error);
        showNotification('Token generation failed', 'danger');
    });
}

function showTokenDetails(tokenId) {
    fetch(`get_token_details.php?token_id=${tokenId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('tokenDetailsContent').innerHTML = data.html;
                showModal('tokenDetailsModal');
            } else {
                showNotification('Failed to load token details', 'danger');
            }
        })
        .catch(error => {
            console.error('Error loading token details:', error);
            showNotification('Error loading token details', 'danger');
        });
}

function cancelToken(tokenId) {
    if (confirm('Are you sure you want to cancel this token? This action cannot be undone.')) {
        fetch('cancel_token.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ token_id: tokenId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Token cancelled successfully', 'success');
                refreshTokenData();
                hideModal('tokenDetailsModal');
            } else {
                showNotification(data.message || 'Failed to cancel token', 'danger');
            }
        })
        .catch(error => {
            console.error('Token cancellation failed:', error);
            showNotification('Token cancellation failed', 'danger');
        });
    }
}

function deleteToken(tokenId) {
    if (confirm('Are you sure you want to permanently delete this token? This action cannot be undone.')) {
        fetch('delete_token.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ token_id: tokenId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Token deleted successfully', 'success');
                refreshTokenData();
                hideModal('tokenDetailsModal');
            } else {
                showNotification(data.message || 'Failed to delete token', 'danger');
            }
        })
        .catch(error => {
            console.error('Token deletion failed:', error);
            showNotification('Token deletion failed', 'danger');
        });
    }
}

function refreshTokenData() {
    fetch('get_token_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update statistics
                document.getElementById('totalTokens').textContent = data.stats.total;
                document.getElementById('activeTokens').textContent = data.stats.active;
                document.getElementById('cancelledTokens').textContent = data.stats.cancelled;
                document.getElementById('expiredTokens').textContent = data.stats.expired;
                
                // Update token list
                document.getElementById('tokenTableBody').innerHTML = data.tokenList;
            }
        })
        .catch(error => {
            console.error('Failed to refresh token data:', error);
        });
}

// Transfer Details
function showTransferDetails(transferId) {
    fetch(`get_transfer_details_simple.php?transfer_id=${transferId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('transferDetailsContent').innerHTML = data.html;
                showModal('transferDetailsModal');
            } else {
                showNotification('Failed to load transfer details', 'danger');
            }
        })
        .catch(error => {
            console.error('Error loading transfer details:', error);
            showNotification('Error loading transfer details', 'danger');
        });
}

// Live Updates
function initLiveUpdates() {
    // Refresh token data every 30 seconds
    setInterval(refreshTokenData, 30000);
    
    // Refresh transfer data every 15 seconds
    setInterval(function() {
        fetch('get_live_transfers_simple.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.transfers) {
                    const tbody = document.getElementById('transferTableBody');
                    if (tbody) {
                        tbody.innerHTML = data.transfers;
                    }
                }
            })
            .catch(error => {
                console.log('Live transfer update failed');
            });
    }, 15000);
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    // Initialize live updates
    initLiveUpdates();
    
    // Form validation
    const generateForm = document.getElementById('generateTokenForm');
    if (generateForm) {
        generateForm.addEventListener('submit', function(e) {
            e.preventDefault();
            generateToken();
        });
    }
});

// Export functions
window.generateToken = generateToken;
window.showTokenDetails = showTokenDetails;
window.cancelToken = cancelToken;
window.deleteToken = deleteToken;
window.refreshTokenData = refreshTokenData;
window.showTransferDetails = showTransferDetails;