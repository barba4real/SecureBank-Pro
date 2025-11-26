// Simple Direct Validation - No Conflicts
(function() {
    'use strict';
    
    // Wait for DOM and all other scripts to load
    setTimeout(function() {
        const form = document.querySelector('form[method="POST"]');
        const submitBtn = document.getElementById('submit_btn');
        
        if (!form || !submitBtn) return;
        
        const requiredFields = [
            'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'marital_status',
            'residential_address', 'email_address', 'phone_number',
            'account_purpose', 'pep_status', 'financial_crimes', 'us_person', 'consent_agreement'
        ];
        
        // Direct DOM manipulation - bypasses all CSS
        function setErrorBorder(element) {
            element.style.setProperty('border', '3px solid #dc3545', 'important');
            element.style.setProperty('box-shadow', '0 0 0 0.2rem rgba(220, 53, 69, 0.25)', 'important');
            element.style.setProperty('background-color', 'rgba(220, 53, 69, 0.05)', 'important');
        }
        
        function setValidBorder(element) {
            element.style.setProperty('border', '3px solid #28a745', 'important');
            element.style.setProperty('box-shadow', '0 0 0 0.2rem rgba(40, 167, 69, 0.25)', 'important');
            element.style.setProperty('background-color', 'rgba(40, 167, 69, 0.05)', 'important');
        }
        
        function clearBorder(element) {
            element.style.removeProperty('border');
            element.style.removeProperty('box-shadow');
            element.style.removeProperty('background-color');
        }
        
        function addErrorMessage(container, message) {
            // Remove existing error
            const existing = container.querySelector('.direct-error-msg');
            if (existing) existing.remove();
            
            // Add new error
            const errorDiv = document.createElement('div');
            errorDiv.className = 'direct-error-msg';
            errorDiv.style.cssText = 'color: #dc3545 !important; font-size: 14px !important; margin-top: 5px !important; font-weight: 600 !important; display: block !important;';
            errorDiv.textContent = message;
            container.appendChild(errorDiv);
        }
        
        function removeErrorMessage(container) {
            const existing = container.querySelector('.direct-error-msg');
            if (existing) existing.remove();
        }
        
        function validateField(fieldName) {
            let field = form.querySelector(`[name="${fieldName}"]`);
            if (!field) return true;
            
            let isValid = false;
            let container = field.closest('.mb-3') || field.closest('.col-md-4') || field.closest('.col-md-6') || field.closest('.col-md-8') || field.parentNode;
            
            // Handle different field types
            if (fieldName === 'consent_agreement') {
                field = document.getElementById('consent_toggle') || field;
                isValid = field.checked;
            } else if (field.type === 'radio') {
                const radioGroup = form.querySelectorAll(`[name="${fieldName}"]`);
                isValid = Array.from(radioGroup).some(radio => radio.checked);
                
                // Style all radio buttons in group
                radioGroup.forEach(radio => {
                    clearBorder(radio);
                    if (isValid) {
                        setValidBorder(radio);
                    } else {
                        setErrorBorder(radio);
                    }
                });
            } else {
                isValid = field.value.trim() !== '';
            }
            
            // Clear previous styling
            if (field.type !== 'radio') {
                clearBorder(field);
            }
            removeErrorMessage(container);
            
            // Apply new styling
            if (isValid) {
                if (field.type !== 'radio') {
                    setValidBorder(field);
                }
            } else {
                if (field.type !== 'radio') {
                    setErrorBorder(field);
                }
                addErrorMessage(container, 'Este campo es obligatorio');
            }
            
            return isValid;
        }
        
        function validateAllFields() {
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
            
            // Scroll to first error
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
            
            if (validateAllFields()) {
                this.submit();
            }
        }, true); // Use capture to override other handlers
        
        console.log('Simple validation loaded - no conflicts');
        
    }, 1000); // Delay to ensure all other scripts load first
    
})();