# EurosBnks JavaScript Architecture - Hybrid Strategy

## Overview

This project implements a **hybrid JavaScript architecture** that combines the benefits of external JavaScript files with inline page-specific configuration. This approach maximizes code reuse and caching while maintaining flexibility for page-specific requirements.

## Architecture Components

### 1. Core Library (`forms-core.js`)
**Purpose**: Reusable form functionality across all application forms
**Benefits**: 
- Browser caching
- Single maintenance point
- Consistent behavior
- Professional error handling

**Features**:
- Consent toggle management
- Date field constraints
- Country dropdown population
- Phone code synchronization
- Form validation enhancements
- Utility functions

### 2. Legacy Compatibility Layer (`questionnaire.js`)
**Purpose**: Maintains backward compatibility while leveraging FormsCore
**Benefits**:
- Smooth migration path
- Fallback support
- Existing code protection

**Features**:
- Auto-detection of FormsCore availability
- Legacy fallback implementation
- Configuration-based initialization

### 3. Page-Specific Configuration (Inline)
**Purpose**: Page-specific settings and PHP data integration
**Benefits**:
- Dynamic configuration
- PHP variable access
- Page-specific customization
- No additional HTTP requests

## Implementation Pattern

### Standard Implementation
```html
<!-- Load core library -->
<script src="../../js/forms-core.js"></script>
<script src="../../js/questionnaire.js"></script>

<!-- Page-specific configuration -->
<script>
window.FormsConfig = {
    consentToggle: {
        toggleId: 'consent_toggle',
        submitSelector: '#submit_btn'
    },
    dateConstraints: {
        selectors: ['input[name="date_of_birth"]'],
        constraints: { minAge: 18 }
    },
    countries: {
        data: <?= json_encode($countries) ?>,
        selectors: 'select[name*="country"]'
    }
};
</script>
```

### Advanced Configuration
```javascript
window.FormsConfig = {
    consentToggle: {
        toggleId: 'consent_toggle',
        submitSelector: '.btn-submit',
        options: {
            disabledOpacity: '0.5',
            enabledOpacity: '1'
        }
    },
    dateConstraints: {
        selectors: [
            'input[name="date_of_birth"]',
            'input[name="id_issue_date"]'
        ],
        constraints: {
            minAge: 18,
            maxAge: 100,
            allowFuture: false
        }
    },
    validation: {
        formSelector: 'form',
        options: {
            realTimeValidation: true,
            highlightErrors: true,
            scrollToError: true,
            errorClass: 'is-invalid',
            successClass: 'is-valid'
        }
    },
    countries: {
        data: countries,
        selectors: 'select[name*="country"], select[name*="nationality"]',
        options: {
            defaultOption: 'Select Country',
            valueField: 'code',
            textField: 'name'
        }
    },
    phoneSync: {
        countries: countries,
        mappings: [
            {country: 'country', code: 'phone_code'},
            {country: 'id_country', code: 'id_phone_code'}
        ]
    }
};
```

## API Reference

### FormsCore.init(config)
Initializes all form components with the provided configuration.

**Parameters**:
- `config` (Object): Complete form configuration

**Returns**: Object with initialization results

### FormsCore.initConsentToggle(toggleId, submitSelector, options)
Sets up consent toggle functionality.

**Parameters**:
- `toggleId` (String): ID of the toggle element
- `submitSelector` (String): CSS selector for submit button
- `options` (Object): Optional configuration

### FormsCore.setDateConstraints(selectors, constraints)
Applies date constraints to form fields.

**Parameters**:
- `selectors` (String|Array): CSS selectors for date fields
- `constraints` (Object): Date constraint configuration

### FormsCore.populateCountries(countries, selectors, options)
Populates country dropdown menus.

**Parameters**:
- `countries` (Array): Array of country objects
- `selectors` (String|Array): CSS selectors for dropdowns
- `options` (Object): Configuration options

### FormsCore.setupPhoneCodeSync(countries, mappings)
Synchronizes phone codes with country selection.

**Parameters**:
- `countries` (Array): Array of country objects with phone codes
- `mappings` (Array): Country-to-phone field mappings

## File Structure

```
js/
├── forms-core.js           # Core reusable library (cached)
├── questionnaire.js        # Legacy compatibility layer
├── country-phone-codes.js  # Country data (existing)
├── floating-language-widget.js  # Language switcher
└── README.md              # This documentation
```

## Migration Guide

### From Legacy to Hybrid

1. **Add FormsCore**: Include `forms-core.js` before existing scripts
2. **Configure**: Define `window.FormsConfig` with page settings
3. **Test**: Verify functionality with both FormsCore and legacy fallback
4. **Optimize**: Remove redundant inline code once FormsCore is confirmed working

### Example Migration

**Before**:
```html
<script>
const toggle = document.getElementById('consent_toggle');
const submitBtn = document.getElementById('submit_btn');
toggle.addEventListener('change', function() {
    submitBtn.disabled = !this.checked;
});
</script>
```

**After**:
```html
<script src="../../js/forms-core.js"></script>
<script>
window.FormsConfig = {
    consentToggle: {
        toggleId: 'consent_toggle',
        submitSelector: '#submit_btn'
    }
};
</script>
```

## Performance Benefits

### Caching
- **forms-core.js**: Cached across all pages (90% of functionality)
- **Inline config**: Page-specific, no caching needed (10% of code)

### Network Optimization
- **Reduced requests**: Shared functionality in single file
- **Smaller pages**: Less inline JavaScript per page
- **Better compression**: External files can be minified/gzipped

### Maintenance Benefits
- **Single source**: Core functionality in one file
- **Consistent behavior**: Same logic across all forms
- **Easy updates**: Change core file affects all pages
- **Type safety**: Better error handling and validation

## Browser Support

- **Modern browsers**: Full FormsCore functionality
- **Legacy browsers**: Automatic fallback to legacy implementation
- **Error handling**: Graceful degradation on script failures

## Security Considerations

- **CSP compliance**: External scripts reduce inline script requirements
- **Input validation**: Built-in form validation enhancements
- **Error logging**: Comprehensive error tracking and reporting
- **Safe selectors**: Protected DOM queries with error handling

## Best Practices

1. **Always include FormsCore first** before page-specific scripts
2. **Define FormsConfig before** DOM ready events
3. **Use configuration objects** instead of direct API calls
4. **Test fallback scenarios** when FormsCore fails to load
5. **Keep inline scripts minimal** - only configuration and PHP integration
6. **Use semantic selectors** for better maintainability
7. **Validate configuration** before passing to FormsCore.init()

## Troubleshooting

### Common Issues

**FormsCore not found**:
- Verify `forms-core.js` is loaded before other scripts
- Check file path and network connectivity

**Configuration not working**:
- Ensure `window.FormsConfig` is defined before DOM ready
- Validate configuration object structure

**Legacy fallback not working**:
- Check `questionnaire.js` is loaded after `forms-core.js`
- Verify legacy selectors match page elements

### Debug Mode

Enable debug logging:
```javascript
window.FormsConfig = {
    debug: true,
    // ... other configuration
};
```

This will provide detailed console logging for troubleshooting.