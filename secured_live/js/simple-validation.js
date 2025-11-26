// Simple working validation
document.addEventListener('DOMContentLoaded', function() {
    console.log('Validation script loaded');
    
    // Add CSS for red/green borders
    const style = document.createElement('style');
    style.textContent = `
        .field-invalid { border: 2px solid #dc3545 !important; }
        .field-valid { border: 2px solid #198754 !important; }
    `;
    document.head.appendChild(style);
    
    const forms = document.querySelectorAll('form');
    console.log('Found forms:', forms.length);
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            console.log('Form submitted');
            
            const requiredFields = form.querySelectorAll('[required]');
            const emptyFields = [];
            
            requiredFields.forEach(field => {
                const isEmpty = !field.value.trim();
                
                if (isEmpty) {
                    field.classList.add('field-invalid');
                    field.classList.remove('field-valid');
                    emptyFields.push(field.name || 'Unknown field');
                } else {
                    field.classList.add('field-valid');
                    field.classList.remove('field-invalid');
                }
            });
            
            if (emptyFields.length > 0) {
                e.preventDefault();
                console.log('Validation failed, showing alert');
                alert('Please fill in these required fields:\n\n' + emptyFields.join('\n'));
                
                // Focus first empty field
                const firstEmpty = form.querySelector('.field-invalid');
                if (firstEmpty) {
                    firstEmpty.focus();
                    firstEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
        
        // Real-time validation
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            field.addEventListener('input', function() {
                if (this.value.trim()) {
                    this.classList.add('field-valid');
                    this.classList.remove('field-invalid');
                } else {
                    this.classList.add('field-invalid');
                    this.classList.remove('field-valid');
                }
            });
        });
    });
});