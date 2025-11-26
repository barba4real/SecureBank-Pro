// Multilingual country names
const countryNames = {
    'AF': { en: 'Afghanistan', fr: 'Afghanistan', de: 'Afghanistan', es: 'Afganistán', it: 'Afghanistan', nl: 'Afghanistan', pt: 'Afeganistão', pl: 'Afganistan', ru: 'Афганистан', sv: 'Afghanistan', tr: 'Afganistan', hr: 'Afganistan', el: 'Αφγανιστάν' },
    'AL': { en: 'Albania', fr: 'Albanie', de: 'Albanien', es: 'Albania', it: 'Albania', nl: 'Albanië', pt: 'Albânia', pl: 'Albania', ru: 'Албания', sv: 'Albanien', tr: 'Arnavutluk', hr: 'Albanija', el: 'Αλβανία' },
    'DZ': { en: 'Algeria', fr: 'Algérie', de: 'Algerien', es: 'Argelia', it: 'Algeria', nl: 'Algerije', pt: 'Argélia', pl: 'Algieria', ru: 'Алжир', sv: 'Algeriet', tr: 'Cezayir', hr: 'Alžir', el: 'Αλγερία' },
    'AR': { en: 'Argentina', fr: 'Argentine', de: 'Argentinien', es: 'Argentina', it: 'Argentina', nl: 'Argentinië', pt: 'Argentina', pl: 'Argentyna', ru: 'Аргентина', sv: 'Argentina', tr: 'Arjantin', hr: 'Argentina', el: 'Αργεντινή' },
    'AU': { en: 'Australia', fr: 'Australie', de: 'Australien', es: 'Australia', it: 'Australia', nl: 'Australië', pt: 'Austrália', pl: 'Australia', ru: 'Австралия', sv: 'Australien', tr: 'Avustralya', hr: 'Australija', el: 'Αυστραλία' },
    'AT': { en: 'Austria', fr: 'Autriche', de: 'Österreich', es: 'Austria', it: 'Austria', nl: 'Oostenrijk', pt: 'Áustria', pl: 'Austria', ru: 'Австрия', sv: 'Österrike', tr: 'Avusturya', hr: 'Austrija', el: 'Αυστρία' },
    'BE': { en: 'Belgium', fr: 'Belgique', de: 'Belgien', es: 'Bélgica', it: 'Belgio', nl: 'België', pt: 'Bélgica', pl: 'Belgia', ru: 'Бельгия', sv: 'Belgien', tr: 'Belçika', hr: 'Belgija', el: 'Βέλγιο' },
    'BR': { en: 'Brazil', fr: 'Brésil', de: 'Brasilien', es: 'Brasil', it: 'Brasile', nl: 'Brazilië', pt: 'Brasil', pl: 'Brazylia', ru: 'Бразилия', sv: 'Brasilien', tr: 'Brezilya', hr: 'Brazil', el: 'Βραζιλία' },
    'BG': { en: 'Bulgaria', fr: 'Bulgarie', de: 'Bulgarien', es: 'Bulgaria', it: 'Bulgaria', nl: 'Bulgarije', pt: 'Bulgária', pl: 'Bułgaria', ru: 'Болгария', sv: 'Bulgarien', tr: 'Bulgaristan', hr: 'Bugarska', el: 'Βουλγαρία' },
    'CA': { en: 'Canada', fr: 'Canada', de: 'Kanada', es: 'Canadá', it: 'Canada', nl: 'Canada', pt: 'Canadá', pl: 'Kanada', ru: 'Канада', sv: 'Kanada', tr: 'Kanada', hr: 'Kanada', el: 'Καναδάς' },
    'CN': { en: 'China', fr: 'Chine', de: 'China', es: 'China', it: 'Cina', nl: 'China', pt: 'China', pl: 'Chiny', ru: 'Китай', sv: 'Kina', tr: 'Çin', hr: 'Kina', el: 'Κίνα' },
    'HR': { en: 'Croatia', fr: 'Croatie', de: 'Kroatien', es: 'Croacia', it: 'Croazia', nl: 'Kroatië', pt: 'Croácia', pl: 'Chorwacja', ru: 'Хорватия', sv: 'Kroatien', tr: 'Hırvatistan', hr: 'Hrvatska', el: 'Κροατία' },
    'CZ': { en: 'Czech Republic', fr: 'République tchèque', de: 'Tschechien', es: 'República Checa', it: 'Repubblica Ceca', nl: 'Tsjechië', pt: 'República Checa', pl: 'Czechy', ru: 'Чехия', sv: 'Tjeckien', tr: 'Çek Cumhuriyeti', hr: 'Češka', el: 'Τσεχία' },
    'DK': { en: 'Denmark', fr: 'Danemark', de: 'Dänemark', es: 'Dinamarca', it: 'Danimarca', nl: 'Denemarken', pt: 'Dinamarca', pl: 'Dania', ru: 'Дания', sv: 'Danmark', tr: 'Danimarka', hr: 'Danska', el: 'Δανία' },
    'EE': { en: 'Estonia', fr: 'Estonie', de: 'Estland', es: 'Estonia', it: 'Estonia', nl: 'Estland', pt: 'Estónia', pl: 'Estonia', ru: 'Эстония', sv: 'Estland', tr: 'Estonya', hr: 'Estonija', el: 'Εσθονία' },
    'FI': { en: 'Finland', fr: 'Finlande', de: 'Finnland', es: 'Finlandia', it: 'Finlandia', nl: 'Finland', pt: 'Finlândia', pl: 'Finlandia', ru: 'Финляндия', sv: 'Finland', tr: 'Finlandiya', hr: 'Finska', el: 'Φινλανδία' },
    'FR': { en: 'France', fr: 'France', de: 'Frankreich', es: 'Francia', it: 'Francia', nl: 'Frankrijk', pt: 'França', pl: 'Francja', ru: 'Франция', sv: 'Frankrike', tr: 'Fransa', hr: 'Francuska', el: 'Γαλλία' },
    'DE': { en: 'Germany', fr: 'Allemagne', de: 'Deutschland', es: 'Alemania', it: 'Germania', nl: 'Duitsland', pt: 'Alemanha', pl: 'Niemcy', ru: 'Германия', sv: 'Tyskland', tr: 'Almanya', hr: 'Njemačka', el: 'Γερμανία' },
    'GR': { en: 'Greece', fr: 'Grèce', de: 'Griechenland', es: 'Grecia', it: 'Grecia', nl: 'Griekenland', pt: 'Grécia', pl: 'Grecja', ru: 'Греция', sv: 'Grekland', tr: 'Yunanistan', hr: 'Grčka', el: 'Ελλάδα' },
    'HU': { en: 'Hungary', fr: 'Hongrie', de: 'Ungarn', es: 'Hungría', it: 'Ungheria', nl: 'Hongarije', pt: 'Hungria', pl: 'Węgry', ru: 'Венгрия', sv: 'Ungern', tr: 'Macaristan', hr: 'Mađarska', el: 'Ουγγαρία' },
    'IS': { en: 'Iceland', fr: 'Islande', de: 'Island', es: 'Islandia', it: 'Islanda', nl: 'IJsland', pt: 'Islândia', pl: 'Islandia', ru: 'Исландия', sv: 'Island', tr: 'İzlanda', hr: 'Island', el: 'Ισλανδία' },
    'IN': { en: 'India', fr: 'Inde', de: 'Indien', es: 'India', it: 'India', nl: 'India', pt: 'Índia', pl: 'Indie', ru: 'Индия', sv: 'Indien', tr: 'Hindistan', hr: 'Indija', el: 'Ινδία' },
    'IE': { en: 'Ireland', fr: 'Irlande', de: 'Irland', es: 'Irlanda', it: 'Irlanda', nl: 'Ierland', pt: 'Irlanda', pl: 'Irlandia', ru: 'Ирландия', sv: 'Irland', tr: 'İrlanda', hr: 'Irska', el: 'Ιρλανδία' },
    'IT': { en: 'Italy', fr: 'Italie', de: 'Italien', es: 'Italia', it: 'Italia', nl: 'Italië', pt: 'Itália', pl: 'Włochy', ru: 'Италия', sv: 'Italien', tr: 'İtalya', hr: 'Italija', el: 'Ιταλία' },
    'JP': { en: 'Japan', fr: 'Japon', de: 'Japan', es: 'Japón', it: 'Giappone', nl: 'Japan', pt: 'Japão', pl: 'Japonia', ru: 'Япония', sv: 'Japan', tr: 'Japonya', hr: 'Japan', el: 'Ιαπωνία' },
    'LV': { en: 'Latvia', fr: 'Lettonie', de: 'Lettland', es: 'Letonia', it: 'Lettonia', nl: 'Letland', pt: 'Letónia', pl: 'Łotwa', ru: 'Латвия', sv: 'Lettland', tr: 'Letonya', hr: 'Latvija', el: 'Λετονία' },
    'LT': { en: 'Lithuania', fr: 'Lituanie', de: 'Litauen', es: 'Lituania', it: 'Lituania', nl: 'Litouwen', pt: 'Lituânia', pl: 'Litwa', ru: 'Литва', sv: 'Litauen', tr: 'Litvanya', hr: 'Litva', el: 'Λιθουανία' },
    'LU': { en: 'Luxembourg', fr: 'Luxembourg', de: 'Luxemburg', es: 'Luxemburgo', it: 'Lussemburgo', nl: 'Luxemburg', pt: 'Luxemburgo', pl: 'Luksemburg', ru: 'Люксембург', sv: 'Luxemburg', tr: 'Lüksemburg', hr: 'Luksemburg', el: 'Λουξεμβούργο' },
    'MT': { en: 'Malta', fr: 'Malte', de: 'Malta', es: 'Malta', it: 'Malta', nl: 'Malta', pt: 'Malta', pl: 'Malta', ru: 'Мальта', sv: 'Malta', tr: 'Malta', hr: 'Malta', el: 'Μάλτα' },
    'NL': { en: 'Netherlands', fr: 'Pays-Bas', de: 'Niederlande', es: 'Países Bajos', it: 'Paesi Bassi', nl: 'Nederland', pt: 'Países Baixos', pl: 'Holandia', ru: 'Нидерланды', sv: 'Nederländerna', tr: 'Hollanda', hr: 'Nizozemska', el: 'Ολλανδία' },
    'NO': { en: 'Norway', fr: 'Norvège', de: 'Norwegen', es: 'Noruega', it: 'Norvegia', nl: 'Noorwegen', pt: 'Noruega', pl: 'Norwegia', ru: 'Норвегия', sv: 'Norge', tr: 'Norveç', hr: 'Norveška', el: 'Νορβηγία' },
    'PL': { en: 'Poland', fr: 'Pologne', de: 'Polen', es: 'Polonia', it: 'Polonia', nl: 'Polen', pt: 'Polónia', pl: 'Polska', ru: 'Польша', sv: 'Polen', tr: 'Polonya', hr: 'Poljska', el: 'Πολωνία' },
    'PT': { en: 'Portugal', fr: 'Portugal', de: 'Portugal', es: 'Portugal', it: 'Portogallo', nl: 'Portugal', pt: 'Portugal', pl: 'Portugalia', ru: 'Португалия', sv: 'Portugal', tr: 'Portekiz', hr: 'Portugal', el: 'Πορτογαλία' },
    'RO': { en: 'Romania', fr: 'Roumanie', de: 'Rumänien', es: 'Rumania', it: 'Romania', nl: 'Roemenië', pt: 'Roménia', pl: 'Rumunia', ru: 'Румыния', sv: 'Rumänien', tr: 'Romanya', hr: 'Rumunjska', el: 'Ρουμανία' },
    'SK': { en: 'Slovakia', fr: 'Slovaquie', de: 'Slowakei', es: 'Eslovaquia', it: 'Slovacchia', nl: 'Slowakije', pt: 'Eslováquia', pl: 'Słowacja', ru: 'Словакия', sv: 'Slovakien', tr: 'Slovakya', hr: 'Slovačka', el: 'Σλοβακία' },
    'SI': { en: 'Slovenia', fr: 'Slovénie', de: 'Slowenien', es: 'Eslovenia', it: 'Slovenia', nl: 'Slovenië', pt: 'Eslovénia', pl: 'Słowenia', ru: 'Словения', sv: 'Slovenien', tr: 'Slovenya', hr: 'Slovenija', el: 'Σλοβενία' },
    'ES': { en: 'Spain', fr: 'Espagne', de: 'Spanien', es: 'España', it: 'Spagna', nl: 'Spanje', pt: 'Espanha', pl: 'Hiszpania', ru: 'Испания', sv: 'Spanien', tr: 'İspanya', hr: 'Španjolska', el: 'Ισπανία' },
    'SE': { en: 'Sweden', fr: 'Suède', de: 'Schweden', es: 'Suecia', it: 'Svezia', nl: 'Zweden', pt: 'Suécia', pl: 'Szwecja', ru: 'Швеция', sv: 'Sverige', tr: 'İsveç', hr: 'Švedska', el: 'Σουηδία' },
    'CH': { en: 'Switzerland', fr: 'Suisse', de: 'Schweiz', es: 'Suiza', it: 'Svizzera', nl: 'Zwitserland', pt: 'Suíça', pl: 'Szwajcaria', ru: 'Швейцария', sv: 'Schweiz', tr: 'İsviçre', hr: 'Švicarska', el: 'Ελβετία' },
    'TR': { en: 'Turkey', fr: 'Turquie', de: 'Türkei', es: 'Turquía', it: 'Turchia', nl: 'Turkije', pt: 'Turquia', pl: 'Turcja', ru: 'Турция', sv: 'Turkiet', tr: 'Türkiye', hr: 'Turska', el: 'Τουρκία' },
    'GB': { en: 'United Kingdom', fr: 'Royaume-Uni', de: 'Vereinigtes Königreich', es: 'Reino Unido', it: 'Regno Unito', nl: 'Verenigd Koninkrijk', pt: 'Reino Unido', pl: 'Wielka Brytania', ru: 'Великобритания', sv: 'Storbritannien', tr: 'Birleşik Krallık', hr: 'Ujedinjeno Kraljevstvo', el: 'Ηνωμένο Βασίλειο' },
    'US': { en: 'United States', fr: 'États-Unis', de: 'Vereinigte Staaten', es: 'Estados Unidos', it: 'Stati Uniti', nl: 'Verenigde Staten', pt: 'Estados Unidos', pl: 'Stany Zjednoczone', ru: 'США', sv: 'USA', tr: 'Amerika Birleşik Devletleri', hr: 'Sjedinjene Države', el: 'Ηνωμένες Πολιτείες' }
};

const phoneCodes = {
    'AF': '+93', 'AL': '+355', 'DZ': '+213', 'AR': '+54', 'AU': '+61', 'AT': '+43', 'BE': '+32', 'BR': '+55', 'BG': '+359', 'CA': '+1', 'CN': '+86', 'HR': '+385', 'CZ': '+420', 'DK': '+45', 'EE': '+372', 'FI': '+358', 'FR': '+33', 'DE': '+49', 'GR': '+30', 'HU': '+36', 'IS': '+354', 'IN': '+91', 'IE': '+353', 'IT': '+39', 'JP': '+81', 'LV': '+371', 'LT': '+370', 'LU': '+352', 'MT': '+356', 'NL': '+31', 'NO': '+47', 'PL': '+48', 'PT': '+351', 'RO': '+40', 'SK': '+421', 'SI': '+386', 'ES': '+34', 'SE': '+46', 'CH': '+41', 'TR': '+90', 'GB': '+44', 'US': '+1'
};

// Get current language from URL path
function getCurrentLanguage() {
    const path = window.location.pathname;
    const match = path.match(/\/(en|fr|de|es|it|nl|pt|pl|ru|sv|tr|hr|el)\//); 
    return match ? match[1] : 'en';
}

// Multilingual placeholder text
const placeholderText = {
    en: 'Select Country',
    fr: 'Sélectionner le pays',
    de: 'Land auswählen',
    es: 'Seleccionar país',
    it: 'Seleziona paese',
    nl: 'Selecteer land',
    pt: 'Selecionar país',
    pl: 'Wybierz kraj',
    ru: 'Выберите страну',
    sv: 'Välj land',
    tr: 'Ülke seçin',
    hr: 'Odaberite zemlju',
    el: 'Επιλέξτε χώρα'
};

// Function to populate country dropdowns
function populateCountryDropdowns() {
    const countrySelects = document.querySelectorAll('select[name="country"], select[name="nationality"], select[name="id_country"], select[name="incorporation_country"], select[name="contact_nationality"], select[name="tax_residency"]');

    console.debug('populateCountryDropdowns: found country select elements:', countrySelects.length);

    countrySelects.forEach(select => {
        try {
            // If the select only has the placeholder option, populate it.
            // If it already has many options, still verify first real option is a country code.
            const hasOnlyPlaceholder = select.options.length <= 1;
            const firstRealOptionIsCountry = select.options.length > 1 && /^[A-Z]{2}$/.test((select.options[1] || {}).value);

            if (hasOnlyPlaceholder || !firstRealOptionIsCountry) {
                // clear and create new placeholder with localized text
                const lang = getCurrentLanguage();
                select.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = placeholderText[lang] || placeholderText['en'];
                select.appendChild(placeholder);
                Object.keys(countryNames).forEach(code => {
                    const option = document.createElement('option');
                    option.value = code;
                    option.textContent = countryNames[code][lang] || countryNames[code]['en'];
                    select.appendChild(option);
                });
            }
        } catch (e) {
            console.error('populateCountryDropdowns: error populating select', select, e);
        }
    });
}

// Populate country dropdowns when page loads
document.addEventListener('DOMContentLoaded', function() {
    populateCountryDropdowns();
    
    // Populate phone code dropdown
    // support both name="phone_code" and legacy id "_select" used in some templates
    const phoneCodeSelect = document.querySelector('select[name="phone_code"], select#_select');
    if (phoneCodeSelect) {
        phoneCodeSelect.innerHTML = '';
        Object.keys(phoneCodes).forEach(code => {
            const option = document.createElement('option');
            option.value = phoneCodes[code];
            option.textContent = phoneCodes[code];
            phoneCodeSelect.appendChild(option);
        });
        phoneCodeSelect.value = '+49';
    }
    
    // Set default country to Germany
    const countrySelect = document.querySelector('select[name="country"]');
    if (countrySelect) {
        countrySelect.value = 'DE';
    }
    
    // Update phone code when country changes
    if (countrySelect && phoneCodeSelect) {
        countrySelect.addEventListener('change', function() {
            const phoneCode = phoneCodes[this.value];
            if (phoneCode) {
                phoneCodeSelect.value = phoneCode;
            }
        });
    }
});