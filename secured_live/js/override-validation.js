// Override browser validation completely
document.addEventListener('DOMContentLoaded', function() {
    console.log('Override validation loaded');
    
    // Add CSS for borders
    const style = document.createElement('style');
    style.textContent = `
        .field-invalid { border: 2px solid #dc3545 !important; box-shadow: 0 0 5px rgba(220, 53, 69, 0.5) !important; }
        .field-valid { border: 2px solid #198754 !important; box-shadow: 0 0 5px rgba(25, 135, 84, 0.5) !important; }
    `;
    document.head.appendChild(style);
    
    // Disable HTML5 validation on all forms
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.setAttribute('novalidate', 'true');
        console.log('Disabled HTML5 validation on form');
        
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Always prevent default first
            console.log('Form submit intercepted');
            
            const requiredFields = form.querySelectorAll('[required]');
            const emptyFields = [];
            
            requiredFields.forEach(field => {
                let isEmpty = false;
                
                if (field.type === 'radio') {
                    isEmpty = !form.querySelector(`input[name="${field.name}"]:checked`);
                } else if (field.type === 'checkbox' && field.hasAttribute('required')) {
                    isEmpty = !field.checked;
                } else {
                    isEmpty = !field.value.trim();
                }
                
                if (isEmpty) {
                    field.classList.add('field-invalid');
                    field.classList.remove('field-valid');
                    const label = getFieldLabel(field);
                    emptyFields.push(label);
                } else {
                    field.classList.add('field-valid');
                    field.classList.remove('field-invalid');
                }
            });
            
            if (emptyFields.length > 0) {
                console.log('Validation failed:', emptyFields);
                alert('Please complete these required fields:\n\n• ' + emptyFields.join('\n• '));
                
                // Focus first invalid field
                const firstInvalid = form.querySelector('.field-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                console.log('Validation passed, submitting form');
                // Remove novalidate and submit
                form.removeAttribute('novalidate');
                form.submit();
            }
        });
        
        // Real-time validation
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            field.addEventListener('input', function() {
                validateFieldRealTime(this);
            });
            field.addEventListener('change', function() {
                validateFieldRealTime(this);
            });
        });
    });
});

function validateFieldRealTime(field) {
    let isValid = false;
    
    if (field.type === 'radio') {
        isValid = document.querySelector(`input[name="${field.name}"]:checked`) !== null;
    } else if (field.type === 'checkbox' && field.hasAttribute('required')) {
        isValid = field.checked;
    } else {
        isValid = field.value.trim() !== '';
    }
    
    if (isValid) {
        field.classList.add('field-valid');
        field.classList.remove('field-invalid');
    } else if (field.value.length > 0 || field.type === 'radio' || field.type === 'checkbox') {
        field.classList.add('field-invalid');
        field.classList.remove('field-valid');
    }
}

function getFieldLabel(field) {
    const label = document.querySelector(`label[for="${field.id}"]`) || 
                 field.closest('.mb-3')?.querySelector('label') ||
                 field.closest('.form-check')?.querySelector('label');
    return label ? label.textContent.replace('*', '').trim() : field.name.replace('_', ' ');
}