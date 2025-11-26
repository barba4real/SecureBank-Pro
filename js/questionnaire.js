/**
 * Questionnaire Forms - Legacy Compatibility Layer
 * This file maintains backward compatibility while leveraging FormsCore
 * @deprecated Use FormsCore.init() with configuration instead
 */

// Legacy initialization for backward compatibility
document.addEventListener('DOMContentLoaded', function() {
    // Check if FormsCore is available
    if (typeof window.FormsCore === 'undefined') {
        console.warn('FormsCore not loaded, falling back to legacy implementation');
        initLegacyForms();
        return;
    }

    // Use FormsCore if available
    try {
        // Default configuration for questionnaire forms
        const defaultConfig = {
            consentToggle: {
                toggleId: 'consent_toggle',
                submitSelector: '.btn-continue, .btn-submit'
            },
            dateConstraints: {
                selectors: [
                    'input[name="date_of_birth"]',
                    'input[name="dob"]',
                    'input[name="holder1_dob"]',
                    'input[name="holder2_dob"]',
                    'input[name="contact_dob"]'
                ],
                constraints: { minAge: 18 }
            },
            validation: {
                formSelector: 'form',
                options: {
                    realTimeValidation: true,
                    highlightErrors: true,
                    scrollToError: true
                }
            }
        };

        // Add countries configuration if available
        if (typeof countries !== 'undefined' && Array.isArray(countries)) {
            defaultConfig.countries = {
                data: countries,
                selectors: 'select[name*="country"], select[name*="nationality"]'
            };

            defaultConfig.phoneSync = {
                countries: countries,
                mappings: [
                    {country: 'incorporation_country', code: 'business_area_code'},
                    {country: 'holder1_country', code: 'holder1_area_code'},
                    {country: 'holder2_country', code: 'holder2_area_code'},
                    {country: 'country', code: 'area_code'}
                ]
            };
        }

        // Handle special age constraints for different form types
        const form = document.querySelector('form');
        if (form && form.action) {
            if (form.action.includes('teen')) {
                defaultConfig.dateConstraints.constraints = { minAge: 13, maxAge: 17 };
            } else if (form.action.includes('student')) {
                defaultConfig.dateConstraints.constraints = { minAge: 17 };
            }
        }

        // Initialize with FormsCore
        window.FormsCore.init(defaultConfig);
        
    } catch (e) {
        console.error('Error initializing FormsCore, falling back to legacy:', e);
        initLegacyForms();
    }
});

// Legacy fallback implementation
function initLegacyForms() {
    try {
        // Legacy consent toggle
        const consentToggle = document.getElementById('consent_toggle');
        const submitBtn = document.querySelector('.btn-continue, .btn-submit');
        
        if (consentToggle && submitBtn) {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            
            consentToggle.addEventListener('change', function() {
                submitBtn.disabled = !this.checked;
                submitBtn.style.opacity = this.checked ? '1' : '0.5';
            });
        }

        // Legacy date constraints
        const dobFields = document.querySelectorAll('input[name="date_of_birth"], input[name="dob"]');
        dobFields.forEach(field => {
            field.max = new Date(new Date().setFullYear(new Date().getFullYear() - 18)).toISOString().split('T')[0];
        });

        // Legacy country population
        if (typeof countries !== 'undefined' && Array.isArray(countries)) {
            const countrySelects = document.querySelectorAll('select[name*="country"], select[name*="nationality"]');
            countrySelects.forEach(select => {
                const isNationality = select.name.includes('nationality');
                select.innerHTML = `<option value="">${isNationality ? 'Seleccionar Nacionalidad' : 'Seleccionar País'}</option>`;
                
                countries.forEach(country => {
                    if (isNationality && country.nationality) {
                        select.innerHTML += `<option value="${country.nationality}">${country.nationality}</option>`;
                    } else if (!isNationality && country.code && country.name) {
                        select.innerHTML += `<option value="${country.code}">${country.name}</option>`;
                    }
                });
            });
        }
    } catch (e) {
        console.error('Legacy forms initialization failed:', e);
    }
}

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { initLegacyForms };
}