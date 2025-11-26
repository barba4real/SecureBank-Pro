// Client-side form validation
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form[method="POST"]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                showError('Please fill in all required fields correctly.');
            }
        });
    });
    
    function validateForm(form) {
        const required = form.querySelectorAll('[required]');
        let valid = true;
        
        required.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                valid = false;
            } else {
                field.classList.remove('is-invalid');
            }
        });
        
        // Email validation
        const emails = form.querySelectorAll('input[type="email"]');
        emails.forEach(email => {
            if (email.value && !isValidEmail(email.value)) {
                email.classList.add('is-invalid');
                valid = false;
            }
        });
        
        return valid;
    }
    
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    function showError(message) {
        const alert = document.createElement('div');
        alert.className = 'alert alert-danger alert-dismissible fade show';
        alert.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
        document.querySelector('.questionnaire-card .p-4').prepend(alert);
    }
});