// Multilingual validation messages
(function() {
    'use strict';
    
    // Get language from HTML lang attribute or URL
    function getCurrentLanguage() {
        return document.documentElement.lang || 
               window.location.pathname.split('/').find(part => 
                   ['de','el','en','es','fr','hr','it','nl','pl','pt','ru','sv','tr'].includes(part)
               ) || 'en';
    }
    
    const validationMessages = {
        en: {
            title: 'Required Fields Missing',
            message: 'Please complete these required fields:',
            button: 'OK, I\'ll complete them'
        },
        de: {
            title: 'Pflichtfelder fehlen',
            message: 'Bitte füllen Sie diese Pflichtfelder aus:',
            button: 'OK, ich werde sie ausfüllen'
        },
        fr: {
            title: 'Champs obligatoires manquants',
            message: 'Veuillez compléter ces champs obligatoires:',
            button: 'OK, je vais les compléter'
        },
        es: {
            title: 'Faltan campos obligatorios',
            message: 'Por favor complete estos campos obligatorios:',
            button: 'OK, los completaré'
        },
        it: {
            title: 'Campi obbligatori mancanti',
            message: 'Si prega di completare questi campi obbligatori:',
            button: 'OK, li completerò'
        },
        nl: {
            title: 'Verplichte velden ontbreken',
            message: 'Vul deze verplichte velden in:',
            button: 'OK, ik zal ze invullen'
        },
        pt: {
            title: 'Campos obrigatórios em falta',
            message: 'Por favor preencha estes campos obrigatórios:',
            button: 'OK, vou preenchê-los'
        },
        pl: {
            title: 'Brakuje wymaganych pól',
            message: 'Proszę wypełnić te wymagane pola:',
            button: 'OK, wypełnię je'
        },
        ru: {
            title: 'Отсутствуют обязательные поля',
            message: 'Пожалуйста, заполните эти обязательные поля:',
            button: 'OK, я заполню их'
        },
        sv: {
            title: 'Obligatoriska fält saknas',
            message: 'Vänligen fyll i dessa obligatoriska fält:',
            button: 'OK, jag ska fylla i dem'
        },
        tr: {
            title: 'Gerekli alanlar eksik',
            message: 'Lütfen bu gerekli alanları doldurun:',
            button: 'Tamam, dolduracağım'
        },
        hr: {
            title: 'Nedostaju obavezna polja',
            message: 'Molimo unesite ova obavezna polja:',
            button: 'U redu, unijet ću ih'
        },
        el: {
            title: 'Λείπουν υποχρεωτικά πεδία',
            message: 'Παρακαλώ συμπληρώστε αυτά τα υποχρεωτικά πεδία:',
            button: 'Εντάξει, θα τα συμπληρώσω'
        }
    };
    
    document.addEventListener('DOMContentLoaded', function() {
        const currentLang = getCurrentLanguage();
        const messages = validationMessages[currentLang] || validationMessages.en;
        
        blockAllValidation();
        setupCustomValidation(messages);
    });
    
    function blockAllValidation() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.setAttribute('novalidate', 'novalidate');
            form.noValidate = true;
        });
        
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
    
    function setupCustomValidation(messages) {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(form => {
            const newForm = form.cloneNode(true);
            form.parentNode.replaceChild(newForm, form);
            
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
                    alert(messages.message + '\n\n• ' + emptyFields.join('\n• '));
                    
                    const firstInvalid = newForm.querySelector('.custom-invalid');
                    if (firstInvalid) {
                        firstInvalid.focus();
                        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                } else {
                    const submitForm = document.createElement('form');
                    submitForm.method = newForm.method;
                    submitForm.action = newForm.action;
                    submitForm.enctype = newForm.enctype;
                    submitForm.style.display = 'none';
                    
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