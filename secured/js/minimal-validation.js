// Minimal validation with targeted modals
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            const emptyFields = [];
            
            requiredFields.forEach(field => {
                if (!field.value.trim() || (field.type === 'radio' && !form.querySelector(`input[name="${field.name}"]:checked`))) {
                    emptyFields.push(getFieldLabel(field));
                }
            });
            
            if (emptyFields.length > 0) {
                e.preventDefault();
                showValidationModal(emptyFields);
            }
        });
    });
});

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
                        ${fields.map(field => `<li><i class="bi bi-arrow-right text-primary"></i> ${field}</li>`).join('')}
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
        document.body.removeChild(modal);
    });
}