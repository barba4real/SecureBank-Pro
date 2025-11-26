// Form Validation with Visual Feedback
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[method="POST"]');
    const submitBtn = document.getElementById('submit_btn');
    
    if (!form || !submitBtn) return;
    
    // Required fields based on 14 essential fields validation
    const requiredFields = [
        'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'marital_status',
        'residential_address', 'email_address', 'phone_number',
        'account_purpose', 'pep_status', 'financial_crimes', 'us_person', 'consent_agreement'
    ];
    
    // CSS for validation states with maximum specificity
    const style = document.createElement('style');
    style.textContent = `
        input.field-error, select.field-error, .form-control.field-error, .form-select.field-error, .form-check-input.field-error {
            border: 3px solid #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
            background-color: rgba(220, 53, 69, 0.05) !important;
        }
        input.field-valid, select.field-valid, .form-control.field-valid, .form-select.field-valid, .form-check-input.field-valid {
            border: 3px solid #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
            background-color: rgba(40, 167, 69, 0.05) !important;
        }
        .error-message {
            color: #dc3545 !important;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: block !important;
            font-weight: 600 !important;
            background-color: rgba(220, 53, 69, 0.1) !important;
            padding: 5px 8px !important;
            border-radius: 4px !important;
        }
    `;
    document.head.appendChild(style);
    
    // Validation function
    function validateField(fieldName) {
        let field = form.querySelector(`[name="${fieldName}"]`);
        let isValid = false;
        
        if (!field) return true;
        
        // Handle different field types
        if (fieldName === 'consent_agreement') {
            field = document.getElementById('consent_toggle') || field;
            isValid = field.checked;
        } else if (field.type === 'radio') {
            const radioGroup = form.querySelectorAll(`[name="${fieldName}"]`);
            isValid = Array.from(radioGroup).some(radio => radio.checked);
            // For radio groups, apply styling to all radios
            radioGroup.forEach(radio => {
                radio.classList.remove('field-error', 'field-valid');
                if (isValid) {
                    radio.classList.add('field-valid');
                } else {
                    radio.classList.add('field-error');
                }
            });
        } else {
            isValid = field.value.trim() !== '';
        }
        
        // Remove existing validation classes, messages, and inline styles
        if (field.type !== 'radio') {
            field.classList.remove('field-error', 'field-valid');
            // Clear any previous inline styles
            field.style.border = '';
            field.style.boxShadow = '';
            field.style.backgroundColor = '';
        }
        
        // Remove existing error message
        const fieldContainer = field.closest('.mb-3') || field.parentNode;
        const existingError = fieldContainer.querySelector('.error-message');
        if (existingError) existingError.remove();
        
        // Apply validation styling and messages with inline styles
        if (isValid) {
            if (field.type !== 'radio') {
                field.classList.add('field-valid');
                // Force inline styles for guaranteed visibility
                field.style.border = '3px solid #28a745';
                field.style.boxShadow = '0 0 0 0.2rem rgba(40, 167, 69, 0.25)';
                field.style.backgroundColor = 'rgba(40, 167, 69, 0.05)';
            }
        } else {
            if (field.type !== 'radio') {
                field.classList.add('field-error');
                // Force inline styles for guaranteed visibility
                field.style.border = '3px solid #dc3545';
                field.style.boxShadow = '0 0 0 0.2rem rgba(220, 53, 69, 0.25)';
                field.style.backgroundColor = 'rgba(220, 53, 69, 0.05)';
            }
            
            // Add error message with inline styles
            const errorMsg = document.createElement('div');
            errorMsg.className = 'error-message';
            errorMsg.textContent = 'Este campo es obligatorio';
            errorMsg.style.color = '#dc3545';
            errorMsg.style.fontSize = '0.875rem';
            errorMsg.style.marginTop = '0.25rem';
            errorMsg.style.display = 'block';
            errorMsg.style.fontWeight = '600';
            errorMsg.style.backgroundColor = 'rgba(220, 53, 69, 0.1)';
            errorMsg.style.padding = '5px 8px';
            errorMsg.style.borderRadius = '4px';
            fieldContainer.appendChild(errorMsg);
        }
        
        return isValid;
    }
    
    // Validate all required fields
    function validateForm() {
        let isFormValid = true;
        let firstErrorField = null;
        
        requiredFields.forEach(fieldName => {
            const isValid = validateField(fieldName);
            if (!isValid) {
                isFormValid = false;
                if (!firstErrorField) {
                    let field = form.querySelector(`[name="${fieldName}"]`);
                    if (fieldName === 'consent_agreement') {
                        field = document.getElementById('consent_toggle') || field;
                    }
                    if (field) firstErrorField = field;
                }
            }
        });
        
        // Scroll to first error field
        if (firstErrorField) {
            firstErrorField.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
            setTimeout(() => firstErrorField.focus(), 300);
        }
        
        return isFormValid;
    }
    
    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (validateForm()) {
            // All fields valid, submit form
            this.submit();
        }
    });
    
    // Real-time validation on field change
    requiredFields.forEach(fieldName => {
        const fields = form.querySelectorAll(`[name="${fieldName}"]`);
        fields.forEach(field => {
            field.addEventListener('change', function() {
                // Only validate if field has been marked as error before
                if (this.classList.contains('field-error') || 
                    form.querySelectorAll(`[name="${fieldName}"].field-error`).length > 0) {
                    validateField(fieldName);
                }
            });
        });
    });
});