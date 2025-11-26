/**
 * Universal Form Validation Library
 * Provides visual feedback for required fields across all forms
 */
window.FormValidationCore = (function() {
    
    function init(config = {}) {
        const form = document.querySelector('form[method="POST"]');
        const submitBtn = document.getElementById('submit_btn');
        
        if (!form || !submitBtn) return;
        
        // Default required fields (can be overridden by config)
        const requiredFields = config.requiredFields || [
            'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'marital_status',
            'residential_address', 'email_address', 'phone_number',
            'account_purpose', 'pep_status', 'financial_crimes', 'us_person', 'consent_agreement'
        ];
        
        // Force border colors using setAttribute (most reliable method)
        function applyErrorStyle(field) {
            field.setAttribute('style', 
                'border: 3px solid #dc3545 !important; ' +
                'box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important; ' +
                'background-color: rgba(220, 53, 69, 0.05) !important;'
            );
            field.classList.add('validation-error');
        }
        
        function applyValidStyle(field) {
            field.setAttribute('style', 
                'border: 3px solid #28a745 !important; ' +
                'box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important; ' +
                'background-color: rgba(40, 167, 69, 0.05) !important;'
            );
            field.classList.add('validation-valid');
        }
        
        function clearStyle(field) {
            field.removeAttribute('style');
            field.classList.remove('validation-error', 'validation-valid');
        }
        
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
                // Apply styling to all radio buttons in group
                radioGroup.forEach(radio => {
                    clearStyle(radio);
                    if (isValid) {
                        applyValidStyle(radio);
                    } else {
                        applyErrorStyle(radio);
                    }
                });
            } else {
                isValid = field.value.trim() !== '';
            }
            
            // Clear existing styles and messages
            if (field.type !== 'radio') {
                clearStyle(field);
            }
            
            // Remove existing error message
            const fieldContainer = field.closest('.mb-3') || field.closest('.col-md-4') || field.closest('.col-md-6') || field.closest('.col-md-8') || field.parentNode;
            const existingError = fieldContainer.querySelector('.validation-error-message');
            if (existingError) existingError.remove();
            
            // Apply new styling and messages
            if (isValid) {
                if (field.type !== 'radio') {
                    applyValidStyle(field);
                }
            } else {
                if (field.type !== 'radio') {
                    applyErrorStyle(field);
                }
                
                // Add error message
                const errorMsg = document.createElement('div');
                errorMsg.className = 'validation-error-message';
                errorMsg.innerHTML = '<small style="color: #dc3545; font-weight: 600; display: block; margin-top: 5px; padding: 5px 8px; background-color: rgba(220, 53, 69, 0.1); border-radius: 4px;">Este campo es obligatorio</small>';
                fieldContainer.appendChild(errorMsg);
            }
            
            return isValid;
        }
        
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
                setTimeout(() => {
                    firstErrorField.focus();
                    // Force focus with click for stubborn fields
                    firstErrorField.click();
                }, 500);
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
        
        // Real-time validation
        requiredFields.forEach(fieldName => {
            const fields = form.querySelectorAll(`[name="${fieldName}"]`);
            fields.forEach(field => {
                ['change', 'blur', 'input'].forEach(eventType => {
                    field.addEventListener(eventType, function() {
                        if (this.classList.contains('validation-error')) {
                            validateField(fieldName);
                        }
                    });
                });
            });
        });
        
        console.log('FormValidationCore initialized with', requiredFields.length, 'required fields');
    }
    
    return {
        init: init
    };
})();

// Auto-initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    if (window.FormValidationCore) {
        window.FormValidationCore.init();
    }
});