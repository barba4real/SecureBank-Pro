// Completely block HTML5/Bootstrap validation and enforce custom validation
(function() {
    'use strict';
    
    // Block validation immediately when script loads
    document.addEventListener('DOMContentLoaded', function() {
        blockAllValidation();
        setupCustomValidation();
    });
    
    // Also block if DOM is already loaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', blockAllValidation);
    } else {
        blockAllValidation();
        setupCustomValidation();
    }
    
    function blockAllValidation() {
        // Disable HTML5 validation on all forms
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.setAttribute('novalidate', 'novalidate');
            form.noValidate = true;
        });
        
        // Block Bootstrap validation classes
        const style = document.createElement('style');
        style.textContent = `
            .was-validated .form-control:valid,
            .was-validated .form-control:invalid,
            .was-validated .form-select:valid,
            .was-validated .form-select:invalid,
            .form-control.is-valid,
            .form-control.is-invalid,
            .form-select.is-valid,
            .form-select.is-invalid {
                border-color: #ced4da !important;
                background-image: none !important;
            }
            
            .custom-invalid { 
                border: 2px solid #dc3545 !important; 
                box-shadow: 0 0 5px rgba(220, 53, 69, 0.5) !important; 
            }
            .custom-valid { 
                border: 2px solid #198754 !important; 
                box-shadow: 0 0 5px rgba(25, 135, 84, 0.5) !important; 
            }
        `;
        document.head.appendChild(style);
    }
    
    function setupCustomValidation() {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(form => {
            // Remove any existing event listeners by cloning
            const newForm = form.cloneNode(true);
            form.parentNode.replaceChild(newForm, form);
            
            // Add our custom validation
            newForm.addEventListener('submit', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                const requiredFields = newForm.querySelectorAll('[required]');
                const emptyFields = [];
                
                requiredFields.forEach(field => {
                    let isEmpty = false;
                    
                    if (field.type === 'radio') {
                        isEmpty = !newForm.querySelector(`input[name="${field.name}"]:checked`);
                    } else if (field.type === 'checkbox' && field.hasAttribute('required')) {
                        isEmpty = !field.checked;
                    } else {
                        isEmpty = !field.value.trim();
                    }
                    
                    if (isEmpty) {
                        field.classList.add('custom-invalid');
                        field.classList.remove('custom-valid');
                        emptyFields.push(getFieldLabel(field));
                    } else {
                        field.classList.add('custom-valid');
                        field.classList.remove('custom-invalid');
                    }
                });
                
                if (emptyFields.length > 0) {
                    alert('Please complete these required fields:\n\n• ' + emptyFields.join('\n• '));
                    
                    const firstInvalid = newForm.querySelector('.custom-invalid');
                    if (firstInvalid) {
                        firstInvalid.focus();
                        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                } else {
                    // Create a new form element to submit without validation
                    const submitForm = document.createElement('form');
                    submitForm.method = newForm.method;
                    submitForm.action = newForm.action;
                    submitForm.enctype = newForm.enctype;
                    submitForm.style.display = 'none';
                    
                    // Copy all form data
                    const formData = new FormData(newForm);
                    for (let [key, value] of formData.entries()) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = value;
                        submitForm.appendChild(input);
                    }
                    
                    document.body.appendChild(submitForm);
                    submitForm.submit();
                }
            });
            
            // Real-time validation
            const requiredFields = newForm.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                field.addEventListener('input', () => validateField(field, newForm));
                field.addEventListener('change', () => validateField(field, newForm));
            });
        });
    }
    
    function validateField(field, form) {
        let isValid = false;
        
        if (field.type === 'radio') {
            isValid = form.querySelector(`input[name="${field.name}"]:checked`) !== null;
        } else if (field.type === 'checkbox' && field.hasAttribute('required')) {
            isValid = field.checked;
        } else {
            isValid = field.value.trim() !== '';
        }
        
        if (isValid) {
            field.classList.add('custom-valid');
            field.classList.remove('custom-invalid');
        } else if (field.value.length > 0 || field.type === 'radio' || field.type === 'checkbox') {
            field.classList.add('custom-invalid');
            field.classList.remove('custom-valid');
        }
    }
    
    function getFieldLabel(field) {
        const label = document.querySelector(`label[for="${field.id}"]`) || 
                     field.closest('.mb-3')?.querySelector('label') ||
                     field.closest('.form-check')?.querySelector('label');
        return label ? label.textContent.replace('*', '').trim() : field.name.replace('_', ' ');
    }
})();