// Consent Modal for Cookie/Privacy Compliance
document.addEventListener('DOMContentLoaded', function() {
    // Check if consent already given
    if (localStorage.getItem('cookieConsent')) {
        return;
    }

    // Multilingual consent text
    const consentText = {
        en: {
            title: 'We use cookies',
            message: 'This website uses cookies to ensure you get the best experience. By continuing to use our site, you accept our use of cookies.',
            accept: 'Accept',
            decline: 'Decline'
        },
        fr: {
            title: 'Nous utilisons des cookies',
            message: 'Ce site utilise des cookies pour vous garantir la meilleure expérience. En continuant à utiliser notre site, vous acceptez notre utilisation des cookies.',
            accept: 'Accepter',
            decline: 'Refuser'
        },
        de: {
            title: 'Wir verwenden Cookies',
            message: 'Diese Website verwendet Cookies, um Ihnen die beste Erfahrung zu bieten. Durch die weitere Nutzung unserer Website akzeptieren Sie unsere Verwendung von Cookies.',
            accept: 'Akzeptieren',
            decline: 'Ablehnen'
        },
        es: {
            title: 'Usamos cookies',
            message: 'Este sitio web utiliza cookies para garantizar que obtenga la mejor experiencia. Al continuar usando nuestro sitio, acepta nuestro uso de cookies.',
            accept: 'Aceptar',
            decline: 'Rechazar'
        }
    };

    // Get current language
    const path = window.location.pathname;
    const langMatch = path.match(/\/(en|fr|de|es|it|nl|pt|pl|ru|sv|tr|hr|el)\//);
    const currentLang = langMatch ? langMatch[1] : 'en';
    const text = consentText[currentLang] || consentText['en'];

    // Create modal HTML
    const modalHTML = `
        <div id="consentModal" class="consent-modal">
            <h6>${text.title}</h6>
            <p>${text.message}</p>
            <div class="btn-group">
                <button id="acceptConsent" class="btn btn-primary">${text.accept}</button>
                <button id="declineConsent" class="btn btn-outline-secondary">${text.decline}</button>
            </div>
        </div>
    `;

    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);

    // Handle consent actions
    document.getElementById('acceptConsent').addEventListener('click', function() {
        localStorage.setItem('cookieConsent', 'accepted');
        document.getElementById('consentModal').remove();
    });

    document.getElementById('declineConsent').addEventListener('click', function() {
        localStorage.setItem('cookieConsent', 'declined');
        document.getElementById('consentModal').remove();
    });
});