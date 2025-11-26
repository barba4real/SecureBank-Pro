/**
 * EurosBnks Forms Core Library
 * Reusable form functionality across all application forms
 * Version: 1.0.0
 */

window.FormsCore = (function() {
    'use strict';

    // Private utility functions
    const utils = {
        /**
         * Safe element selection with error handling
         */
        safeSelect: function(selector, context = document) {
            try {
                return context.querySelector(selector);
            } catch (e) {
                console.warn(`FormsCore: Invalid selector "${selector}"`, e);
                return null;
            }
        },

        /**
         * Safe element selection for multiple elements
         */
        safeSelectAll: function(selector, context = document) {
            try {
                return context.querySelectorAll(selector);
            } catch (e) {
                console.warn(`FormsCore: Invalid selector "${selector}"`, e);
                return [];
            }
        },

        /**
         * Debounce function for performance optimization
         */
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Log errors with context
         */
        logError: function(context, error, details = {}) {
            console.error(`FormsCore [${context}]:`, error, details);
        }
    };

    // Public API
    return {
        /**
         * Initialize consent toggle functionality
         * @param {string} toggleId - ID of the toggle element
         * @param {string} submitSelector - CSS selector for submit button
         * @param {Object} options - Configuration options
         */
        initConsentToggle: function(toggleId, submitSelector, options = {}) {
            try {
                const toggle = utils.safeSelect(`#${toggleId}`);
                const submitBtn = utils.safeSelect(submitSelector);
                
                if (!toggle || !submitBtn) {
                    console.warn('FormsCore: Consent toggle or submit button not found', {
                        toggleId,
                        submitSelector,
                        toggleFound: !!toggle,
                        submitFound: !!submitBtn
                    });
                    return false;
                }

                const config = {
                    disabledOpacity: '0.5',
                    enabledOpacity: '1',
                    disabledCursor: 'not-allowed',
                    enabledCursor: 'pointer',
                    ...options
                };

                // Initialize submit button state
                submitBtn.disabled = !toggle.checked;
                submitBtn.style.opacity = toggle.checked ? config.enabledOpacity : config.disabledOpacity;
                submitBtn.style.cursor = toggle.checked ? config.enabledCursor : config.disabledCursor;

                // Add event listener
                toggle.addEventListener('change', function() {
                    try {
                        const isChecked = this.checked;
                        submitBtn.disabled = !isChecked;
                        submitBtn.style.opacity = isChecked ? config.enabledOpacity : config.disabledOpacity;
                        submitBtn.style.cursor = isChecked ? config.enabledCursor : config.disabledCursor;
                        
                        // Trigger custom event
                        submitBtn.dispatchEvent(new CustomEvent('consentToggled', {
                            detail: { agreed: isChecked }
                        }));
                    } catch (e) {
                        utils.logError('consentToggle.change', e);
                    }
                });

                return true;
            } catch (e) {
                utils.logError('initConsentToggle', e, { toggleId, submitSelector });
                return false;
            }
        },

        /**
         * Set date constraints for form fields
         * @param {string|Array} selectors - CSS selectors for date fields
         * @param {Object} constraints - Date constraint configuration
         */
        setDateConstraints: function(selectors, constraints = {}) {
            try {
                const config = {
                    minAge: 18,
                    maxAge: null,
                    allowFuture: false,
                    allowPast: true,
                    ...constraints
                };

                const selectorArray = Array.isArray(selectors) ? selectors : [selectors];
                let fieldsProcessed = 0;

                selectorArray.forEach(selector => {
                    const fields = utils.safeSelectAll(selector);
                    
                    fields.forEach(field => {
                        try {
                            const today = new Date();
                            
                            // Set maximum date (minimum age)
                            if (config.minAge) {
                                const maxDate = new Date();
                                maxDate.setFullYear(today.getFullYear() - config.minAge);
                                field.max = maxDate.toISOString().split('T')[0];
                            }
                            
                            // Set minimum date (maximum age)
                            if (config.maxAge) {
                                const minDate = new Date();
                                minDate.setFullYear(today.getFullYear() - config.maxAge);
                                field.min = minDate.toISOString().split('T')[0];
                            }
                            
                            // Handle future dates
                            if (!config.allowFuture && !field.max) {
                                field.max = today.toISOString().split('T')[0];
                            }
                            
                            fieldsProcessed++;
                        } catch (e) {
                            utils.logError('setDateConstraints.field', e, { field: field.name });
                        }
                    });
                });

                return fieldsProcessed;
            } catch (e) {
                utils.logError('setDateConstraints', e, { selectors, constraints });
                return 0;
            }
        },

        /**
         * Populate country dropdowns
         * @param {Array} countries - Array of country objects
         * @param {string|Array} selectors - CSS selectors for country dropdowns
         * @param {Object} options - Configuration options
         */
        populateCountries: function(countries, selectors, options = {}) {
            try {
                if (!Array.isArray(countries) || countries.length === 0) {
                    console.warn('FormsCore: Invalid or empty countries array');
                    return false;
                }

                const config = {
                    defaultOption: 'Seleccionar País',
                    nationalityOption: 'Seleccionar Nacionalidad',
                    valueField: 'code',
                    textField: 'name',
                    nationalityField: 'nationality',
                    ...options
                };

                const selectorArray = Array.isArray(selectors) ? selectors : [selectors];
                let selectsProcessed = 0;

                selectorArray.forEach(selector => {
                    const selects = utils.safeSelectAll(selector);
                    
                    selects.forEach(select => {
                        try {
                            const isNationality = select.name.includes('nationality');
                            const defaultText = isNationality ? config.nationalityOption : config.defaultOption;
                            
                            // Clear existing options
                            select.innerHTML = `<option value="">${defaultText}</option>`;
                            
                            // Add country options
                            countries.forEach(country => {
                                if (isNationality && country[config.nationalityField]) {
                                    const option = document.createElement('option');
                                    option.value = country[config.nationalityField];
                                    option.textContent = country[config.nationalityField];
                                    select.appendChild(option);
                                } else if (!isNationality && country[config.valueField] && country[config.textField]) {
                                    const option = document.createElement('option');
                                    option.value = country[config.valueField];
                                    option.textContent = country[config.textField];
                                    select.appendChild(option);
                                }
                            });
                            
                            selectsProcessed++;
                        } catch (e) {
                            utils.logError('populateCountries.select', e, { select: select.name });
                        }
                    });
                });

                return selectsProcessed;
            } catch (e) {
                utils.logError('populateCountries', e, { selectors, options });
                return 0;
            }
        },

        /**
         * Setup phone code synchronization with country selection
         * @param {Array} countries - Array of country objects with phone codes
         * @param {Array} mappings - Array of country-to-phone field mappings
         */
        setupPhoneCodeSync: function(countries, mappings) {
            try {
                if (!Array.isArray(countries) || !Array.isArray(mappings)) {
                    console.warn('FormsCore: Invalid countries or mappings array');
                    return false;
                }

                let mappingsProcessed = 0;

                mappings.forEach(mapping => {
                    try {
                        const countrySelect = utils.safeSelect(`select[name="${mapping.country}"]`);
                        const codeField = utils.safeSelect(`input[name="${mapping.code}"], select[name="${mapping.code}"]`);
                        
                        if (countrySelect && codeField) {
                            countrySelect.addEventListener('change', function() {
                                try {
                                    const selectedCountry = countries.find(c => c.code === this.value);
                                    if (selectedCountry && selectedCountry.phone) {
                                        codeField.value = selectedCountry.phone;
                                        
                                        // Trigger change event for dependent fields
                                        codeField.dispatchEvent(new Event('change'));
                                    }
                                } catch (e) {
                                    utils.logError('phoneCodeSync.change', e);
                                }
                            });
                            
                            mappingsProcessed++;
                        }
                    } catch (e) {
                        utils.logError('setupPhoneCodeSync.mapping', e, { mapping });
                    }
                });

                return mappingsProcessed;
            } catch (e) {
                utils.logError('setupPhoneCodeSync', e, { mappings });
                return 0;
            }
        },

        /**
         * Initialize form validation enhancements
         * @param {string} formSelector - CSS selector for the form
         * @param {Object} options - Validation options
         */
        initFormValidation: function(formSelector, options = {}) {
            try {
                const form = utils.safeSelect(formSelector);
                if (!form) {
                    console.warn('FormsCore: Form not found', formSelector);
                    return false;
                }

                const config = {
                    realTimeValidation: true,
                    highlightErrors: true,
                    scrollToError: true,
                    errorClass: 'is-invalid',
                    successClass: 'is-valid',
                    ...options
                };

                // Disable HTML5 validation
                form.setAttribute('novalidate', 'novalidate');
                form.noValidate = true;

                if (config.realTimeValidation) {
                    // Add real-time validation
                    const inputs = form.querySelectorAll('input, select, textarea');
                    inputs.forEach(input => {
                        const debouncedValidation = utils.debounce(() => {
                            this.validateField(input, config);
                        }, 300);

                        input.addEventListener('blur', () => this.validateField(input, config));
                        input.addEventListener('input', debouncedValidation);
                    });
                }

                // Form submission validation
                form.addEventListener('submit', (e) => {
                    if (!this.validateForm(form, config)) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                });

                return true;
            } catch (e) {
                utils.logError('initFormValidation', e, { formSelector });
                return false;
            }
        },

        /**
         * Validate individual field
         * @param {HTMLElement} field - The field to validate
         * @param {Object} config - Validation configuration
         */
        validateField: function(field, config = {}) {
            try {
                const isValid = field.checkValidity();
                
                if (config.highlightErrors) {
                    field.classList.remove(config.errorClass, config.successClass);
                    field.classList.add(isValid ? config.successClass : config.errorClass);
                }

                return isValid;
            } catch (e) {
                utils.logError('validateField', e, { field: field.name });
                return false;
            }
        },

        /**
         * Validate entire form
         * @param {HTMLElement} form - The form to validate
         * @param {Object} config - Validation configuration
         */
        validateForm: function(form, config = {}) {
            try {
                const inputs = form.querySelectorAll('input, select, textarea');
                let isFormValid = true;
                let firstInvalidField = null;

                inputs.forEach(input => {
                    const isFieldValid = this.validateField(input, config);
                    if (!isFieldValid) {
                        isFormValid = false;
                        if (!firstInvalidField) {
                            firstInvalidField = input;
                        }
                    }
                });

                // Scroll to first error if configured
                if (!isFormValid && firstInvalidField && config.scrollToError) {
                    firstInvalidField.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center' 
                    });
                    firstInvalidField.focus();
                }

                return isFormValid;
            } catch (e) {
                utils.logError('validateForm', e);
                return false;
            }
        },

        /**
         * Initialize all form components with configuration
         * @param {Object} config - Complete form configuration
         */
        init: function(config = {}) {
            try {
                const results = {
                    consentToggle: false,
                    dateConstraints: 0,
                    countries: 0,
                    phoneSync: 0,
                    validation: false
                };

                // Initialize consent toggle
                if (config.consentToggle) {
                    results.consentToggle = this.initConsentToggle(
                        config.consentToggle.toggleId,
                        config.consentToggle.submitSelector,
                        config.consentToggle.options
                    );
                }

                // Set date constraints
                if (config.dateConstraints) {
                    results.dateConstraints = this.setDateConstraints(
                        config.dateConstraints.selectors,
                        config.dateConstraints.constraints
                    );
                }

                // Populate countries
                if (config.countries && config.countries.data) {
                    results.countries = this.populateCountries(
                        config.countries.data,
                        config.countries.selectors,
                        config.countries.options
                    );
                }

                // Setup phone code sync
                if (config.phoneSync && config.phoneSync.countries && config.phoneSync.mappings) {
                    results.phoneSync = this.setupPhoneCodeSync(
                        config.phoneSync.countries,
                        config.phoneSync.mappings
                    );
                }

                // Initialize form validation
                if (config.validation) {
                    results.validation = this.initFormValidation(
                        config.validation.formSelector,
                        config.validation.options
                    );
                }

                console.log('FormsCore initialized:', results);
                return results;
            } catch (e) {
                utils.logError('init', e, { config });
                return null;
            }
        },

        /**
         * Get library version and info
         */
        version: '1.0.0',
        
        /**
         * Utility functions for external use
         */
        utils: {
            safeSelect: utils.safeSelect,
            safeSelectAll: utils.safeSelectAll,
            debounce: utils.debounce
        }
    };
})();

// Auto-initialize on DOM ready if configuration is available
document.addEventListener('DOMContentLoaded', function() {
    if (window.FormsConfig) {
        window.FormsCore.init(window.FormsConfig);
    }
});