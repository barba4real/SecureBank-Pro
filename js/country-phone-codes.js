// Country and Phone Code Data
const countries = [
    { code: 'DE', name: 'Germany', nationality: 'German', phone: '+49' },
    { code: 'FR', name: 'France', nationality: 'French', phone: '+33' },
    { code: 'IT', name: 'Italy', nationality: 'Italian', phone: '+39' },
    { code: 'ES', name: 'Spain', nationality: 'Spanish', phone: '+34' },
    { code: 'NL', name: 'Netherlands', nationality: 'Dutch', phone: '+31' },
    { code: 'BE', name: 'Belgium', nationality: 'Belgian', phone: '+32' },
    { code: 'AT', name: 'Austria', nationality: 'Austrian', phone: '+43' },
    { code: 'FI', name: 'Finland', nationality: 'Finnish', phone: '+358' },
    { code: 'PT', name: 'Portugal', nationality: 'Portuguese', phone: '+351' },
    { code: 'GR', name: 'Greece', nationality: 'Greek', phone: '+30' },
    { code: 'IE', name: 'Ireland', nationality: 'Irish', phone: '+353' },
    { code: 'LU', name: 'Luxembourg', nationality: 'Luxembourgish', phone: '+352' },
    { code: 'MT', name: 'Malta', nationality: 'Maltese', phone: '+356' },
    { code: 'CY', name: 'Cyprus', nationality: 'Cypriot', phone: '+357' },
    { code: 'EE', name: 'Estonia', nationality: 'Estonian', phone: '+372' },
    { code: 'LV', name: 'Latvia', nationality: 'Latvian', phone: '+371' },
    { code: 'LT', name: 'Lithuania', nationality: 'Lithuanian', phone: '+370' },
    { code: 'SK', name: 'Slovakia', nationality: 'Slovak', phone: '+421' },
    { code: 'SI', name: 'Slovenia', nationality: 'Slovenian', phone: '+386' },
    { code: 'CZ', name: 'Czech Republic', nationality: 'Czech', phone: '+420' },
    { code: 'PL', name: 'Poland', nationality: 'Polish', phone: '+48' },
    { code: 'HU', name: 'Hungary', nationality: 'Hungarian', phone: '+36' },
    { code: 'RO', name: 'Romania', nationality: 'Romanian', phone: '+40' },
    { code: 'BG', name: 'Bulgaria', nationality: 'Bulgarian', phone: '+359' },
    { code: 'HR', name: 'Croatia', nationality: 'Croatian', phone: '+385' },
    { code: 'DK', name: 'Denmark', nationality: 'Danish', phone: '+45' },
    { code: 'SE', name: 'Sweden', nationality: 'Swedish', phone: '+46' },
    { code: 'NO', name: 'Norway', nationality: 'Norwegian', phone: '+47' },
    { code: 'IS', name: 'Iceland', nationality: 'Icelandic', phone: '+354' },
    { code: 'CH', name: 'Switzerland', nationality: 'Swiss', phone: '+41' },
    { code: 'GB', name: 'United Kingdom', nationality: 'British', phone: '+44' },
    { code: 'US', name: 'United States', nationality: 'American', phone: '+1' },
    { code: 'CA', name: 'Canada', nationality: 'Canadian', phone: '+1' }
];

// Populate country dropdown
function populateCountryDropdown() {
    const countrySelect = document.querySelector('select[name="country"]');
    if (!countrySelect) return;
    
    countries.forEach(country => {
        const option = document.createElement('option');
        option.value = country.code;
        option.textContent = country.name;
        countrySelect.appendChild(option);
    });
}

// Initialize country phone integration
function initCountryPhoneIntegration() {
    const countrySelect = document.querySelector('select[name="country"]');
    const phoneCodeInput = document.querySelector('input[name="phone_code"]');
    
    if (!countrySelect || !phoneCodeInput) return;
    
    populateCountryDropdown();
    
    // Update phone code when country changes
    countrySelect.addEventListener('change', function() {
        const selectedCountry = countries.find(c => c.code === this.value);
        if (selectedCountry) {
            phoneCodeInput.value = selectedCountry.phone;
        }
    });
    
    // Update country when phone code changes
    phoneCodeInput.addEventListener('input', function() {
        const selectedCountry = countries.find(c => c.phone === this.value);
        if (selectedCountry) {
            countrySelect.value = selectedCountry.code;
        }
    });
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initCountryPhoneIntegration();
    
    // Populate nationality dropdown
    const nationalitySelect = document.querySelector('select[name="nationality"]');
    if (nationalitySelect) {
        countries.forEach(country => {
            const option = document.createElement('option');
            option.value = country.code;
            option.textContent = country.nationality;
            nationalitySelect.appendChild(option);
        });
    }
    
    // Populate ID country dropdown
    const idCountrySelect = document.querySelector('select[name="id_country"]');
    if (idCountrySelect) {
        countries.forEach(country => {
            const option = document.createElement('option');
            option.value = country.code;
            option.textContent = country.name;
            idCountrySelect.appendChild(option);
        });
    }
});