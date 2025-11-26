// Token Request Functionality
document.addEventListener('DOMContentLoaded', function() {
    
    // Request Token Button Handler - check multiple possible IDs
    const requestTokenBtn = document.getElementById('request-token-btn') || 
                           document.getElementById('requestTokenBtn') ||
                           document.getElementById('request_token_btn') ||
                           document.querySelector('.request-token-btn') ||
                           document.querySelector('[data-action="request-token"]');
    
    if (requestTokenBtn) {
        requestTokenBtn.addEventListener('click', function() {
            const beneficiaryName = document.getElementById('beneficiary_name').value;
            const beneficiaryIban = document.getElementById('beneficiary_iban').value;
            const amount = document.getElementById('amount').value;
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            
            if (!beneficiaryName || !beneficiaryIban || !amount) {
                alert('Please fill in all required fields before requesting a token');
                return;
            }
            
            // Store original text and disable button
            if (!requestTokenBtn.getAttribute('data-original-text')) {
                requestTokenBtn.setAttribute('data-original-text', requestTokenBtn.innerHTML);
            }
            requestTokenBtn.disabled = true;
            requestTokenBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Requesting...';
            
            // Make AJAX request
            fetch('request_token.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    beneficiary_name: beneficiaryName,
                    beneficiary_iban: beneficiaryIban,
                    amount: amount,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    showTokenRequestSuccess(data.token, data.message);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Network error occurred');
            })
            .finally(() => {
                // Re-enable button
                requestTokenBtn.disabled = false;
                requestTokenBtn.innerHTML = requestTokenBtn.getAttribute('data-original-text') || '<i class="bi bi-shield-check"></i> Request Token';
            });
        });
    }
    
    function showTokenRequestSuccess(token, message) {
        const modal = document.createElement('div');
        modal.className = 'modal fade';
        modal.innerHTML = `
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-check-circle"></i> Token Requested</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-success">
                            <strong>Success!</strong> ${message}
                        </div>
                        <p><strong>Token:</strong> <code>${token}</code></p>
                        <p class="text-muted">
                            <i class="bi bi-info-circle"></i> 
                            Your token has been created and is pending admin approval. 
                            You will receive it via email/SMS once approved.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        const bootstrapModal = new bootstrap.Modal(modal);
        bootstrapModal.show();
        modal.addEventListener('hidden.bs.modal', () => modal.remove());
    }
});