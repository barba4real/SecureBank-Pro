// Enhanced validation with field targeting and visual feedback
document.addEventListener('DOMContentLoaded', function() {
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
    return field.value.trim() !== '';
}

function validateField(field) {
    if (isFieldValid(field)) {
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
    } else {
        field.classList.remove('is-valid');
        field.classList.add('is-invalid');
    }
}

function getFieldLabel(field) {
    const label = document.querySelector(`label[for="${field.id}"]`) || 
                 field.closest('.mb-3')?.querySelector('label') ||
                 field.closest('.form-check')?.querySelector('label');
    return label ? label.textContent.replace('*', '').trim() : field.name;
}

function showValidationModal(fields) {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">Required Fields Missing</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please complete the following required fields:</p>
                    <ul class="list-unstyled">
                        ${fields.map(field => `<li><i class="bi bi-arrow-right text-primary"></i> ${field.label}</li>`).join('')}
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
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
            fields[0].element.focus();
            fields[0].element.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
        if (!document.querySelector('input[name="generated_iban"]')) {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'generated_iban';
            hiddenInput.value = iban;
            e.target.form.appendChild(hiddenInput);
        } else {
            document.querySelector('input[name="generated_iban"]').value = iban;
        }
    }
});