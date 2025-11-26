// Dashboard JavaScript functionality
document.addEventListener('DOMContentLoaded', function() {
    // SPA Navigation functionality
    initializeSPANavigation();
    
    // All transfer modal, PIN, and keypad workflow is now handled by the inline script in dashboard.php as per user's working version.
    
    // Transfer type selection
    const transferTypeCards = document.querySelectorAll('.transfer-type-card');
    const transferTitle = document.getElementById('transfer-title');
    const transferType = document.getElementById('transfer_type');
    const bankDetails = document.getElementById('bank-details');
    
    transferTypeCards.forEach(card => {
        card.addEventListener('click', function() {
            const type = this.dataset.type;
            
            // Update active card
            transferTypeCards.forEach(c => c.classList.remove('border-primary', 'bg-light'));
            this.classList.add('border-primary', 'bg-light');
            
            // Update form
            if (transferType) transferType.value = type;
            
            // Update title
            const titles = {
                'sepa': 'SEPA Transfer',
                'internal': 'Internal Transfer', 
                'international': 'International Transfer'
            };
            if (transferTitle) transferTitle.textContent = titles[type] || 'Transfer';
            
            // Show/hide bank details
            if (bankDetails) {
                bankDetails.style.display = type === 'internal' ? 'none' : 'block';
            }
        });
    });
    
    // Recent beneficiaries
    const beneficiaryItems = document.querySelectorAll('.beneficiary-item');
    beneficiaryItems.forEach(item => {
        const useBtn = item.querySelector('.use-beneficiary');
        if (useBtn) {
            useBtn.addEventListener('click', function() {
                const name = item.dataset.name;
                const iban = item.dataset.iban;
                const bank = item.dataset.bank;
                
                // Fill form fields - clear any existing content first
                const nameField = document.getElementById('beneficiary_name');
                const ibanField = document.getElementById('beneficiary_iban');
                const bankField = document.getElementById('bank_name');
                
                if (nameField) {
                    nameField.value = '';
                    nameField.value = name || '';
                }
                if (ibanField) {
                    ibanField.value = '';
                    ibanField.value = iban || '';
                }
                if (bankField) {
                    bankField.value = '';
                    bankField.value = bank || '';
                }
            });
        }
    });
    
    // Card details toggle
    const toggleCardDetails = document.getElementById('toggle-card-details');
    const cardNumberDisplay = document.getElementById('card-number-display');
    
    if (toggleCardDetails && cardNumberDisplay) {
        toggleCardDetails.addEventListener('click', function() {
            const isHidden = cardNumberDisplay.innerHTML.includes('****');
            const fullNumber = cardNumberDisplay.dataset.full;
            const icon = this.querySelector('i');
            
            if (isHidden && fullNumber) {
                // Show full number
                const formatted = fullNumber.match(/.{1,4}/g).join(' ');
                cardNumberDisplay.innerHTML = `<span>${formatted}</span>`;
                icon.className = 'bi bi-eye-slash';
            } else {
                // Hide number
                cardNumberDisplay.innerHTML = '<span>****</span><span>****</span><span>****</span><span>' + fullNumber.slice(-4) + '</span>';
                icon.className = 'bi bi-eye';
            }
        });
    }
    
    // Transfer form validation
    const transferForm = document.getElementById('transfer-form');
    const submitTransferBtn = document.getElementById('submit-transfer');
    
    if (transferForm && submitTransferBtn) {
        const requiredFields = ['from_account', 'beneficiary_name', 'beneficiary_iban', 'amount'];
        
        function validateTransferForm() {
            const fromAccount = document.getElementById('from_account')?.value?.trim();
            const beneficiaryName = document.getElementById('beneficiary_name')?.value?.trim();
            const beneficiaryIban = document.getElementById('beneficiary_iban')?.value?.trim();
            const amount = document.getElementById('amount')?.value;
            
            const isValid = fromAccount && beneficiaryName && beneficiaryIban && amount && parseFloat(amount) > 0;
            
            if (isValid) {
                submitTransferBtn.disabled = false;
                submitTransferBtn.classList.remove('disabled');
            } else {
                submitTransferBtn.disabled = true;
                submitTransferBtn.classList.add('disabled');
            }
            console.log('Validation:', { fromAccount, beneficiaryName, beneficiaryIban, amount, isValid });
        }
        
        // Add event listeners to form fields
        requiredFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field) {
                field.addEventListener('input', validateTransferForm);
                field.addEventListener('change', validateTransferForm);
            }
        });
        
        // Add listener for transfer type changes
        const transferTypeField = document.getElementById('transfer_type');
        if (transferTypeField) {
            transferTypeField.addEventListener('change', validateTransferForm);
        }
        
        // Initial validation
        validateTransferForm();
        
        // Update transfer summary
        function updateTransferSummary() {
            const amountField = document.getElementById('amount');
            const priorityField = document.getElementById('priority');
            const summaryAmount = document.getElementById('summary-amount');
            const summaryFee = document.getElementById('summary-fee');
            const summaryTotal = document.getElementById('summary-total');
            
            if (amountField && summaryAmount && summaryFee && summaryTotal) {
                const amount = parseFloat(amountField.value) || 0;
                const priority = priorityField ? priorityField.value : 'standard';
                
                const fees = {
                    'standard': 1.50,
                    'express': 3.50,
                    'instant': 6.00
                };
                
                const fee = fees[priority] || 1.50;
                const total = amount + fee;
                
                summaryAmount.textContent = `€${amount.toFixed(2)}`;
                summaryFee.textContent = `€${fee.toFixed(2)}`;
                summaryTotal.textContent = `€${total.toFixed(2)}`;
            }
        }
        
        // Add event listeners for summary updates
        const amountField = document.getElementById('amount');
        const priorityField = document.getElementById('priority');
        
        if (amountField) {
            amountField.addEventListener('input', updateTransferSummary);
        }
        if (priorityField) {
            priorityField.addEventListener('change', updateTransferSummary);
        }
        
    }
    
    // PIN and token workflow is now handled by inline script in dashboard.php
    
    
    // Update PIN display dots
    function updatePinDisplay() {
        for (let i = 1; i <= 4; i++) {
            const dot = document.getElementById(`transfer-pin${i}`);
            if (dot) {
                dot.classList.toggle('filled', i <= transferPin.length);
            }
        }
        
        const confirmBtn = document.getElementById('pin-confirm');
        if (confirmBtn) {
            confirmBtn.disabled = transferPin.length !== 4;
        }
    }
    

    // Bind keypad events (for shuffled keypad)
    function bindKeypadEvents() {
        document.querySelectorAll('.transfer-keypad-btn').forEach(btn => {
            btn.onclick = function() {
                if (transferPin.length < 4) {
                    transferPin += this.dataset.num;
                    updatePinDisplay();
                }
            };
        });
        document.getElementById('transfer-pin-delete')?.addEventListener('click', function() {
            if (transferPin.length > 0) {
                transferPin = transferPin.slice(0, -1);
                updatePinDisplay();
            }
        });
        document.getElementById('transfer-pin-clear')?.addEventListener('click', function() {
            transferPin = '';
            updatePinDisplay();
        });
    }
    
    // PIN confirmation
    document.getElementById('pin-confirm')?.addEventListener('click', function() {
        if (transferPin.length === 4) {
            // Validate PIN (in real app, this would be server-side)
            if (transferPin === '1234') { // Demo PIN
                const pinModal = bootstrap.Modal.getInstance(document.getElementById('pinEntryModal'));
                pinModal.hide();
                showTokenModal();
            } else {
                showPinError('Invalid PIN. Please try again.');
                // Re-render keypad for next attempt
                renderKeypad('transfer-keypad', 'transfer-keypad-btn', 'transfer-pin-clear', 'transfer-pin-delete');
                bindKeypadEvents();
            }
        }
    });
    
    // Token workflow variables
    let currentToken = '';
    let tokenType = 'TKN';
    let tokenAttempts = 0;
    
    // Show token modal
    function showTokenModal() {
        generateToken();
        const modal = new bootstrap.Modal(document.getElementById('tokenModal'));
        modal.show();
    }
    
    // Generate random token
    function generateToken() {
        const tokens = ['TKN', 'ZTKN', 'ETKN'];
        tokenType = tokens[Math.floor(Math.random() * tokens.length)];
        currentToken = Math.floor(Math.random() * 900000) + 100000; // 6-digit number
        
        document.getElementById('token-type').textContent = tokenType;
        document.getElementById('token-value').textContent = currentToken;
        document.getElementById('token-input').value = '';
        document.getElementById('token-error').classList.add('d-none');
        
        // Auto-expire token after 60 seconds
        setTimeout(() => {
            if (document.getElementById('tokenModal').classList.contains('show')) {
                showTokenError('Token expired. Please try again.');
                generateToken();
            }
        }, 60000);
    }
    
    // Validate token
    document.getElementById('confirm-token')?.addEventListener('click', function() {
        const enteredToken = document.getElementById('token-input').value.trim();
        
        if (enteredToken === currentToken.toString()) {
            const tokenModal = bootstrap.Modal.getInstance(document.getElementById('tokenModal'));
            tokenModal.hide();
            showTransferModal();
        } else {
            tokenAttempts++;
            if (tokenAttempts >= 3) {
                showTokenError('Maximum attempts exceeded. Transaction cancelled.');
                setTimeout(() => {
                    const tokenModal = bootstrap.Modal.getInstance(document.getElementById('tokenModal'));
                    tokenModal.hide();
                }, 2000);
            } else {
                showTokenError(`Invalid token. ${3 - tokenAttempts} attempts remaining.`);
            }
        }
    });
    
    function showTokenError(message) {
        const errorDiv = document.getElementById('token-error');
        errorDiv.textContent = message;
        errorDiv.classList.remove('d-none');
    }
    
    function showPinError(message) {
        const messageDiv = document.getElementById('pin-message');
        messageDiv.className = 'alert alert-danger';
        messageDiv.textContent = message;
        messageDiv.classList.remove('d-none');
        transferPin = '';
        updatePinDisplay();
        setTimeout(() => {
            messageDiv.classList.add('d-none');
        }, 3000);
    }
    
    // Transfer modal functions
    function showTransferModal() {
        const modal = new bootstrap.Modal(document.getElementById('transferProcessModal'));
        
        // Populate modal with form data
        const fromAccount = document.getElementById('from_account');
        const beneficiaryName = document.getElementById('beneficiary_name');
        const beneficiaryIban = document.getElementById('beneficiary_iban');
        const bankName = document.getElementById('bank_name');
        const bicCode = document.getElementById('bic_code');
        const amount = document.getElementById('amount');
        const reference = document.getElementById('reference');
        
        if (fromAccount) {
            const selectedOption = fromAccount.options[fromAccount.selectedIndex];
            document.getElementById('modal-from-account').textContent = selectedOption.text;
        }
        
        if (beneficiaryName) {
            document.getElementById('modal-beneficiary').textContent = beneficiaryName.value;
        }
        
        if (beneficiaryIban) {
            document.getElementById('modal-iban').textContent = beneficiaryIban.value;
        }
        
        if (bankName && bankName.value) {
            document.getElementById('modal-bank').textContent = bankName.value;
        }
        
        if (bicCode && bicCode.value) {
            document.getElementById('modal-bic').textContent = bicCode.value;
        }
        
        if (amount) {
            document.getElementById('modal-amount').textContent = `€${parseFloat(amount.value).toFixed(2)}`;
        }
        
        if (reference && reference.value) {
            document.getElementById('modal-reference').textContent = reference.value;
            document.getElementById('modal-reference-section').style.display = 'block';
        } else {
            document.getElementById('modal-reference-section').style.display = 'none';
        }
        
        modal.show();
    }
    
    // Transfer confirmation is now handled by inline script in dashboard.php
    
    // Show progress modal - token verification handled by inline script
    function showProgressModal() {
        // This function is now handled by the inline script in dashboard.php
        // which implements proper token verification workflow
        console.log('Progress modal handling moved to inline script');
    }
    
    // Export transactions
    window.exportTransactions = function() {
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'csv');
        window.location.href = 'export_transactions.php?' + params.toString();
    };
    
    // Account details modal
    window.showAccountDetails = function(accountId, type, number, balance, status) {
        alert(`Account Details:\nType: ${type}\nNumber: ${number}\nBalance: €${balance}\nStatus: ${status}`);
    };
    
    window.showAccountSettings = function(accountId, type) {
        alert(`Account settings for ${type} account (${accountId}) - Feature coming soon`);
    };
    
    window.downloadStatement = function(accountId) {
        window.open(`download_statement.php?account=${accountId}`, '_blank');
    };
    
    // Card management functions
    window.updateCardStatus = function(status) {
        fetch('process_card_management.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=update_card_status&status=${status}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(() => alert('Failed to update card status'));
    };
    
    window.saveCardSettings = function() {
        const formData = new FormData(document.getElementById('card-controls-form'));
        formData.append('action', 'save_card_settings');
        
        fetch('process_card_management.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Settings saved successfully!');
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(() => alert('Failed to save settings'));
    };
    
    window.resetCardSettings = function() {
        if (confirm('Reset all card settings to default values?')) {
            location.reload();
        }
    };
    
    // Card management event listeners
    document.getElementById('order-additional-card')?.addEventListener('click', function() {
        alert('Additional card ordering - Feature coming soon');
    });
    
    document.getElementById('upgrade-card')?.addEventListener('click', function() {
        alert('Card upgrade - Feature coming soon');
    });
    
    document.getElementById('virtual-card')?.addEventListener('click', function() {
        alert('Virtual card creation - Feature coming soon');
    });
    
    document.getElementById('travel-notification')?.addEventListener('click', function() {
        alert('Travel notification - Feature coming soon');
    });
    
    // Token modal is now handled by dashboard.php inline script
    
    // SPA Navigation System
    function initializeSPANavigation() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarWrapper = document.getElementById('sidebar-wrapper');
        const pageTitle = document.getElementById('page-title');
        
        // Sidebar toggle functionality
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebarWrapper.classList.toggle('toggled');
            });
        }
        
        // Handle SPA navigation
        document.querySelectorAll('.spa-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                const targetSection = this.getAttribute('href');
                if (targetSection && targetSection.startsWith('#')) {
                    navigateToSection(targetSection.substring(1));
                    
                    // Update active navigation
                    document.querySelectorAll('.spa-link').forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update page title
                    const sectionTitles = {
                        'dashboard-section': 'Dashboard',
                        'accounts-section': 'My Accounts',
                        'transactions-section': 'Transaction History',
                        'transfer-section': 'Funds Transfer',
                        'cards-section': 'Card Management',
                        'profile-section': 'My Profile'
                    };
                    
                    if (pageTitle) {
                        pageTitle.textContent = sectionTitles[targetSection.substring(1)] || 'Dashboard';
                    }
                }
            });
        });
        
        // Handle URL hash changes
        window.addEventListener('hashchange', function() {
            const hash = window.location.hash.substring(1);
            if (hash) {
                navigateToSection(hash);
            }
        });
        
        // Initialize with current hash or default to dashboard
        const initialHash = window.location.hash.substring(1) || 'dashboard-section';
        navigateToSection(initialHash);
    }
    
    function navigateToSection(sectionId) {
        // Hide all sections
        document.querySelectorAll('.dashboard-content').forEach(section => {
            section.classList.add('d-none');
        });
        
        // Show target section
        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.classList.remove('d-none');
        }
        
        // Update URL hash without triggering hashchange
        if (window.location.hash !== '#' + sectionId) {
            history.replaceState(null, null, '#' + sectionId);
        }
    }
});