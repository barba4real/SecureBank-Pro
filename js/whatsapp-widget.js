// WhatsApp Support Widget
document.addEventListener('DOMContentLoaded', function() {
    // WhatsApp support number
    const whatsappNumber = '+33748504539';
    
    // Multilingual messages
    const messages = {
        en: 'Hello! I need help with SecureBank services.',
        fr: 'Bonjour! J\'ai besoin d\'aide avec les services SecureBank.',
        de: 'Hallo! Ich brauche Hilfe mit SecureBank-Diensten.',
        es: 'Hola! Necesito ayuda con los servicios de SecureBank.'
    };

    // Get current language
    const path = window.location.pathname;
    const langMatch = path.match(/\/(en|fr|de|es|it|nl|pt|pl|ru|sv|tr|hr|el)\//);
    const currentLang = langMatch ? langMatch[1] : 'en';
    const message = messages[currentLang] || messages['en'];

    // Create WhatsApp widget
    const whatsappWidget = `
        <div class="whatsapp-widget">
            <a href="https://wa.me/${whatsappNumber}?text=${encodeURIComponent(message)}" 
               target="_blank" 
               class="whatsapp-btn"
               title="Contact Support">
                <i class="bi bi-whatsapp"></i>
            </a>
        </div>
    `;

    // Add widget to page
    document.body.insertAdjacentHTML('beforeend', whatsappWidget);
});