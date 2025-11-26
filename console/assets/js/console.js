// Floating Language Widget
class FloatingLanguageWidget {
    constructor() {
        this.currentLang = this.getCurrentLanguage();
        this.init();
    }

    getCurrentLanguage() {
        // Check current path for language
        const currentPath = window.location.pathname;
        if (currentPath.includes('/fr/')) {
            return 'fr';
        } else if (currentPath.includes('/en/')) {
            return 'en';
        }
        
        // Default to English
        return 'en';
    }

    init() {
        this.createWidget();
        this.attachEventListeners();
        this.updatePageLanguage();
    }

    createWidget() {
        const widget = document.createElement('div');
        widget.id = 'floating-language-widget';
        widget.innerHTML = `
            <div class="language-toggle" id="languageToggle">
                <img src="https://flagcdn.com/w20/${this.currentLang === 'fr' ? 'fr' : 'gb'}.png" 
                     alt="${this.currentLang === 'fr' ? 'Français' : 'English'}" 
                     class="flag-icon">
                <span class="lang-code">${this.currentLang.toUpperCase()}</span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="language-options" id="languageOptions">
                ${this.currentLang === 'en' ? 
                    '<div class="language-option" data-lang="fr"><img src="https://flagcdn.com/w20/fr.png" alt="Français" class="flag-icon"><span>Français</span></div>' :
                    '<div class="language-option" data-lang="en"><img src="https://flagcdn.com/w20/gb.png" alt="English" class="flag-icon"><span>English</span></div>'
                }
            </div>
        `;

        document.body.appendChild(widget);
    }

    attachEventListeners() {
        const toggle = document.getElementById('languageToggle');
        const options = document.getElementById('languageOptions');
        const languageOptions = document.querySelectorAll('.language-option');

        // Toggle dropdown
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            toggle.classList.toggle('active');
            options.classList.toggle('show');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', () => {
            toggle.classList.remove('active');
            options.classList.remove('show');
        });

        // Language selection
        languageOptions.forEach(option => {
            option.addEventListener('click', (e) => {
                e.stopPropagation();
                const selectedLang = option.dataset.lang;
                this.changeLanguage(selectedLang);
            });
        });
    }

    changeLanguage(lang) {
        if (lang === this.currentLang) return;

        // Get current page name
        const currentPath = window.location.pathname;
        const currentPage = currentPath.split('/').pop() || 'dashboard.php';
        
        // Navigate to correct console language folder
        window.location.href = '../' + lang + '/' + currentPage;
    }

    updatePageLanguage() {
        // Basic translations
        const translations = {
            en: {
                'welcome': 'Welcome',
                'login': 'Log In',
                'register': 'Apply now',
                'personal': 'Personal',
                'business': 'Business',
                'about': 'About',
                'help': 'Help',
                'home': 'Home',
                'services': 'Services',
                'accounts': 'Accounts',
                'contact': 'Contact'
            },
            fr: {
                'welcome': 'Bienvenue',
                'login': 'Connexion',
                'register': 'Postuler maintenant',
                'personal': 'Personnel',
                'business': 'Entreprise',
                'about': 'À propos',
                'help': 'Aide',
                'home': 'Accueil',
                'services': 'Services',
                'accounts': 'Comptes',
                'contact': 'Contact'
            }
        };

        // Update page title
        if (this.currentLang === 'fr') {
            document.title = document.title.replace('SecureBank - Secure Online Banking', 'SecureBank - Banque en ligne sécurisée');
        } else {
            document.title = document.title.replace('SecureBank - Banque en ligne sécurisée', 'SecureBank - Secure Online Banking');
        }

        // Update navigation items
        const navItems = document.querySelectorAll('[data-translate]');
        navItems.forEach(item => {
            const key = item.dataset.translate;
            if (translations[this.currentLang][key]) {
                item.textContent = translations[this.currentLang][key];
            }
        });
    }
}

// Initialize the widget when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new FloatingLanguageWidget();
});