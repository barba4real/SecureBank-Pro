// Beautiful Form Validation
document.addEventListener('DOMContentLoaded', function() {
    
    // Custom validation styles
    const style = document.createElement('style');
    style.textContent = `
        .form-control.is-valid, .form-select.is-valid {
            border: 3px solid #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
            background-color: rgba(40, 167, 69, 0.05) !important;
        }
        
        .form-control.is-invalid, .form-select.is-invalid {
            border: 3px solid #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
            background-color: rgba(220, 53, 69, 0.05) !important;
        }
        
        .form-check-input.is-invalid {
            border: 2px solid #dc3545 !important;
        }
        
        .form-check-input.is-valid {
            border: 2px solid #28a745 !important;
        }
        
        .form-control:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        
        .validation-message {
            display: none;
            margin-top: 0.25rem;
            font-size: 0.875em;
        }
        
        .validation-message.show {
            display: block;
        }
        
        .validation-message.success {
            color: #198754;
        }
        
        .validation-message.error {
            color: #dc3545;
        }
        
        .form-floating .form-control.is-valid ~ label {
            color: #198754;
        }
        
        .form-floating .form-control.is-invalid ~ label {
            color: #dc3545;
        }
    `;
    document.head.appendChild(style);
    
    // Validation rules
    const validationRules = {
        required: (value) => {
            return value.trim() !== '';
        },
        
        email: (value) => {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(value);
        },
        
        minLength: (value, min) => {
            return value.length >= min;
        },
        
        maxLength: (value, max) => {
            return value.length <= max;
        },
        
        numeric: (value) => {
            return /^\d+$/.test(value);
        },
        
        decimal: (value) => {
            return /^\d+(\.\d{1,2})?$/.test(value);
        },
        
        iban: (value) => {
            const raw = value.replace(/\s/g, '').toUpperCase();
            if (!raw) return true; // empty handled by required rule
            const fullIbanPattern = /^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/; // Generic full IBAN structure
            const genericAccountPattern = /^[A-Z0-9]{6,}$/; // Relaxed generic identifier
            return fullIbanPattern.test(raw) || genericAccountPattern.test(raw);
        },
        
        pin: (value) => {
            return /^\d{4}$/.test(value);
        },
        
        phone: (value) => {
            return /^[\+]?[1-9][\d]{0,15}$/.test(value.replace(/\s/g, ''));
        }
    };
    
    // Error messages
    const errorMessages = {
        required: 'This field is required',
        email: 'Please enter a valid email address',
        minLength: 'Minimum {min} characters required',
        maxLength: 'Maximum {max} characters allowed',
        numeric: 'Please enter numbers only',
        decimal: 'Please enter a valid amount',
    iban: 'Enter a full IBAN or at least 6 letters/numbers',
        pin: 'PIN must be 4 digits',
        phone: 'Please enter a valid phone number',
        match: 'Fields do not match'
    };
    
    // Initialize validation for all forms (including forms without novalidate)
    const forms = document.querySelectorAll('form[novalidate], form[method="POST"]');
    forms.forEach(initializeFormValidation);
    
    // Special handling for personal questionnaire forms
    const personalForm = document.querySelector('form[action*="process_personal_application"]');
    if (personalForm) {
        initializePersonalFormValidation(personalForm);
    }
    
    function initializeFormValidation(form) {
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            // Create validation message element
            const validationMessage = document.createElement('div');
            validationMessage.className = 'validation-message';
            input.parentNode.insertBefore(validationMessage, input.nextSibling);
            
            // Add event listeners
            input.addEventListener('blur', () => validateField(input));
            input.addEventListener('input', () => {
                if (input.classList.contains('is-invalid') || input.classList.contains('is-valid')) {
                    validateField(input);
                }
            });
        });
        
        // Form submission validation
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isValid = true;
            inputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });
            
            if (isValid) {
                // Form is valid, allow submission
                this.removeEventListener('submit', arguments.callee);
                this.submit();
            } else {
                // Focus first invalid field
                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            }
        });
    }
    
    function validateField(input) {
        const rules = getValidationRules(input);
        const value = input.value;
        let isValid = true;
        let errorMessage = '';
        
        // Skip validation for disabled or readonly fields
        if (input.disabled || input.readOnly) {
            return true;
        }
        
        for (const rule of rules) {
            if (!validateRule(value, rule)) {
                isValid = false;
                errorMessage = getErrorMessage(rule);
                break;
            }
        }
        
        updateFieldValidation(input, isValid, errorMessage);
        return isValid;
    }
    
    function getValidationRules(input) {
        const rules = [];
        
        // Required validation
        if (input.hasAttribute('required')) {
            rules.push({ type: 'required' });
        }
        
        // Type-based validation
        switch (input.type) {
            case 'email':
                if (input.value) rules.push({ type: 'email' });
                break;
            case 'number':
                if (input.value) rules.push({ type: 'decimal' });
                break;
            case 'tel':
                if (input.value) rules.push({ type: 'phone' });
                break;
        }
        
        // Attribute-based validation
        if (input.hasAttribute('minlength')) {
            rules.push({ type: 'minLength', value: parseInt(input.getAttribute('minlength')) });
        }
        
        if (input.hasAttribute('maxlength')) {
            rules.push({ type: 'maxLength', value: parseInt(input.getAttribute('maxlength')) });
        }
        
        // Custom validation based on name/id
        if (input.name === 'beneficiary_iban' || input.id === 'beneficiary_iban') {
            if (input.value) rules.push({ type: 'iban' });
        }
        
        if (input.name === 'pin' || input.id === 'pin' || input.classList.contains('pin-input')) {
            if (input.value) rules.push({ type: 'pin' });
        }
        
        if (input.name === 'amount' || input.id === 'amount') {
            if (input.value) rules.push({ type: 'decimal' });
        }
        
        // Match validation (for password confirmation, etc.)
        const matchField = input.getAttribute('data-match');
        if (matchField) {
            const matchInput = document.querySelector(`[name="${matchField}"], #${matchField}`);
            if (matchInput) {
                rules.push({ type: 'match', matchValue: matchInput.value });
            }
        }
        
        return rules;
    }
    
    function validateRule(value, rule) {
        switch (rule.type) {
            case 'required':
                return validationRules.required(value);
            case 'email':
                return validationRules.email(value);
            case 'minLength':
                return validationRules.minLength(value, rule.value);
            case 'maxLength':
                return validationRules.maxLength(value, rule.value);
            case 'numeric':
                return validationRules.numeric(value);
            case 'decimal':
                return validationRules.decimal(value);
            case 'iban':
                return validationRules.iban(value);
            case 'pin':
                return validationRules.pin(value);
            case 'phone':
                return validationRules.phone(value);
            case 'match':
                return value === rule.matchValue;
            default:
                return true;
        }
    }
    
    function getErrorMessage(rule) {
        let message = errorMessages[rule.type] || 'Invalid input';
        
        // Replace placeholders
        if (rule.value) {
            message = message.replace(`{${rule.type.replace('Length', '')}}`, rule.value);
        }
        
        return message;
    }
    
    function updateFieldValidation(input, isValid, errorMessage) {
        const validationMessage = input.parentNode.querySelector('.validation-message');
        
        // Remove existing classes
        input.classList.remove('is-valid', 'is-invalid');
        
        if (input.value.trim() === '') {
            // Empty field - remove validation styles
            if (validationMessage) {
                validationMessage.classList.remove('show', 'success', 'error');
            }
            return;
        }
        
        if (isValid) {
            input.classList.add('is-valid');
            if (validationMessage) {
                validationMessage.classList.remove('show', 'error');
                validationMessage.classList.add('success');
                validationMessage.textContent = '✓ Valid';
                validationMessage.classList.add('show');
            }
        } else {
            input.classList.add('is-invalid');
            if (validationMessage) {
                validationMessage.classList.remove('show', 'success');
                validationMessage.classList.add('error');
                validationMessage.textContent = errorMessage;
                validationMessage.classList.add('show');
            }
        }
    }
    
    // Real-time IBAN formatting
    document.addEventListener('input', function(e) {
        if (e.target.matches('[name="beneficiary_iban"], #beneficiary_iban')) {
            const input = e.target;
            const stripped = input.value.replace(/\s/g, '').toUpperCase();
            const fullIbanPattern = /^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/;
            let output = stripped;
            // Only format with spaces if it looks like a full IBAN
            if (fullIbanPattern.test(stripped)) {
                output = stripped.replace(/(.{4})/g, '$1 ').trim();
            }
            if (input.value !== output) {
                const start = input.selectionStart;
                input.value = output;
                input.setSelectionRange(output.length, output.length);
            }
        }
    });
    
    // Amount formatting
    document.addEventListener('input', function(e) {
        if (e.target.matches('[name="amount"], #amount')) {
            const input = e.target;
            let value = input.value;
            
            // Remove any non-numeric characters except decimal point
            value = value.replace(/[^0-9.]/g, '');
            
            // Ensure only one decimal point
            const parts = value.split('.');
            if (parts.length > 2) {
                value = parts[0] + '.' + parts.slice(1).join('');
            }
            
            // Limit to 2 decimal places
            if (parts[1] && parts[1].length > 2) {
                value = parts[0] + '.' + parts[1].substring(0, 2);
            }
            
            input.value = value;
        }
    });
});

    function initializePersonalFormValidation(form) {
        const requiredFields = [
            'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'marital_status',
            'residential_address', 'email_address', 'phone_number',
            'account_purpose', 'pep_status', 'financial_crimes', 'us_person', 'consent_agreement'
        ];
        
        function validatePersonalField(fieldName) {
            let field = form.querySelector(`[name="${fieldName}"]`);
            if (!field) return true;
            
            let isValid = false;
            
            if (fieldName === 'consent_agreement') {
                field = document.getElementById('consent_toggle') || field;
                isValid = field.checked;
                // Don't apply validation styling to consent toggle to preserve slider appearance
                const container = field.closest('.mb-3') || field.closest('.col-md-4') || field.closest('.col-md-6') || field.closest('.col-md-8') || field.parentNode;
                let errorMsg = container.querySelector('.personal-error-msg');
                
                if (!isValid) {
                    if (!errorMsg) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'personal-error-msg validation-message error show';
                        errorMsg.style.cssText = 'color: #dc3545 !important; font-size: 14px !important; margin-top: 5px !important; display: block !important; font-weight: 600 !important;';
                        container.appendChild(errorMsg);
                    }
                    errorMsg.textContent = 'Debe aceptar los términos y condiciones';
                } else if (errorMsg) {
                    errorMsg.remove();
                }
                
                return isValid; // Skip the general validation styling for consent
            } else if (field.type === 'radio') {
                const radioGroup = form.querySelectorAll(`[name="${fieldName}"]`);
                isValid = Array.from(radioGroup).some(radio => radio.checked);
                // Apply validation to all radios in group
                radioGroup.forEach(radio => {
                    radio.classList.remove('is-valid', 'is-invalid');
                    radio.classList.add(isValid ? 'is-valid' : 'is-invalid');
                });
            } else {
                isValid = field.value.trim() !== '';
            }
            
            // Apply validation classes
            if (field.type !== 'radio') {
                field.classList.remove('is-valid', 'is-invalid');
                field.classList.add(isValid ? 'is-valid' : 'is-invalid');
            }
            
            // Handle error messages
            const container = field.closest('.mb-3') || field.closest('.col-md-4') || field.closest('.col-md-6') || field.closest('.col-md-8') || field.parentNode;
            let errorMsg = container.querySelector('.personal-error-msg');
            
            if (!isValid) {
                if (!errorMsg) {
                    errorMsg = document.createElement('div');
                    errorMsg.className = 'personal-error-msg validation-message error show';
                    errorMsg.style.cssText = 'color: #dc3545 !important; font-size: 14px !important; margin-top: 5px !important; display: block !important; font-weight: 600 !important;';
                    container.appendChild(errorMsg);
                }
                errorMsg.textContent = 'Este campo es obligatorio';
            } else if (errorMsg) {
                errorMsg.remove();
            }
            
            return isValid;
        }
        
        function validateAllPersonalFields() {
            let isFormValid = true;
            let firstErrorField = null;
            
            requiredFields.forEach(fieldName => {
                const isValid = validatePersonalField(fieldName);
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
            
            if (firstErrorField) {
                firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => firstErrorField.focus(), 300);
            }
            
            return isFormValid;
        }
        
        // Override form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (validateAllPersonalFields()) {
                this.submit();
            }
        }, true);
        
        console.log('Personal form validation initialized');
    }

// Export validation functions for external use
window.BeautifulValidation = {
    validateForm: function(formSelector) {
        const form = document.querySelector(formSelector);
        if (!form) return false;
        
        const inputs = form.querySelectorAll('input, select, textarea');
        let isValid = true;
        
        inputs.forEach(input => {
            if (!validateField(input)) {
                isValid = false;
            }
        });
        
        return isValid;
    },
    
    resetValidation: function(formSelector) {
        const form = document.querySelector(formSelector);
        if (!form) return;
        
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.classList.remove('is-valid', 'is-invalid');
            const validationMessage = input.parentNode.querySelector('.validation-message');
            if (validationMessage) {
                validationMessage.classList.remove('show', 'success', 'error');
            }
        });
    }
};