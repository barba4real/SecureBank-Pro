// Fixed validation with working modal and visual feedback
document.addEventListener('DOMContentLoaded', function() {
    // Add FontAwesome if not present
    if (!document.querySelector('link[href*="font-awesome"]')) {
        const fa = document.createElement('link');
        fa.rel = 'stylesheet';
        fa.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
        document.head.appendChild(fa);
    }

    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        // Real-time validation
        form.querySelectorAll('[required]').forEach(field => {
            field.addEventListener('input', () => validateField(field));
            field.addEventListener('change', () => validateField(field));
        });
        
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            const emptyFields = [];
            
            requiredFields.forEach(field => {
                if (!isFieldValid(field)) {
                    emptyFields.push({
                        element: field,
                        label: getFieldLabel(field)
                    });
                    field.classList.add('is-invalid');
                    field.classList.remove('is-valid');
                } else {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                }
            });
            
            if (emptyFields.length > 0) {
                e.preventDefault();
                showValidationModal(emptyFields);
            }
        });
    });
});

function isFieldValid(field) {
    if (field.type === 'radio') {
        return document.querySelector(`input[name="${field.name}"]:checked`) !== null;
    }
    if (field.type === 'checkbox' && field.hasAttribute('required')) {
        return field.checked;
    }
    return field.value.trim() !== '';
}

function validateField(field) {
    if (isFieldValid(field)) {
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
    } else {
        field.classList.remove('is-valid');
        if (field.value.length > 0) { // Only show invalid if user started typing
            field.classList.add('is-invalid');
        }
    }
}

function getFieldLabel(field) {
    const label = document.querySelector(`label[for="${field.id}"]`) || 
                 field.closest('.mb-3')?.querySelector('label') ||
                 field.closest('.form-check')?.querySelector('label');
    return label ? label.textContent.replace('*', '').trim() : field.name.replace('_', ' ');
}

function showValidationModal(fields) {
    // Remove existing modal if any
    const existingModal = document.getElementById('validationModal');
    if (existingModal) {
        existingModal.remove();
    }

    const modal = document.createElement('div');
    modal.id = 'validationModal';
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Required Fields Missing</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please complete the following required fields:</p>
                    <ul class="list-unstyled">
                        ${fields.map(field => `<li class="mb-2"><i class="bi bi-arrow-right text-primary"></i> <strong>${field.label}</strong></li>`).join('')}
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK, I'll complete them</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    modal.addEventListener('hidden.bs.modal', () => {
        // Focus first invalid field
        if (fields.length > 0) {
            setTimeout(() => {
                fields[0].element.focus();
                fields[0].element.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 100);
        }
        document.body.removeChild(modal);
    });
}

// IBAN Generation with correct country lengths
function generateIBAN(country) {
    const ibanFormats = {
        'Germany': { code: 'DE', length: 22, bankLength: 8, accountLength: 10 },
        'France': { code: 'FR', length: 27, bankLength: 10, accountLength: 11 },
        'Spain': { code: 'ES', length: 24, bankLength: 8, accountLength: 12 },
        'Italy': { code: 'IT', length: 27, bankLength: 11, accountLength: 12 },
        'Netherlands': { code: 'NL', length: 18, bankLength: 4, accountLength: 10 },
        'Portugal': { code: 'PT', length: 25, bankLength: 8, accountLength: 11 },
        'Poland': { code: 'PL', length: 28, bankLength: 8, accountLength: 16 },
        'Sweden': { code: 'SE', length: 24, bankLength: 3, accountLength: 17 },
        'Turkey': { code: 'TR', length: 26, bankLength: 9, accountLength: 13 },
        'Croatia': { code: 'HR', length: 21, bankLength: 7, accountLength: 10 },
        'Greece': { code: 'GR', length: 27, bankLength: 7, accountLength: 16 }
    };
    
    const format = ibanFormats[country] || ibanFormats['Germany'];
    const checkDigits = Math.floor(Math.random() * 99).toString().padStart(2, '0');
    const bankCode = Math.random().toString().substr(2, format.bankLength).padStart(format.bankLength, '0');
    const accountNumber = Math.random().toString().substr(2, format.accountLength).padStart(format.accountLength, '0');
    
    return `${format.code}${checkDigits}${bankCode}${accountNumber}`;
}

// Auto-generate IBAN when country is selected
document.addEventListener('change', function(e) {
    if (e.target.name === 'country') {
        const iban = generateIBAN(e.target.options[e.target.selectedIndex].text);
        console.log('Generated IBAN:', iban);
        // Store for backend processing
        let hiddenInput = document.querySelector('input[name="generated_iban"]');
        if (!hiddenInput) {
            hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'generated_iban';
            e.target.form.appendChild(hiddenInput);
        }
        hiddenInput.value = iban;
    }
});