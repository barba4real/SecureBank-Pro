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

        // Add CSS styles
        const style = document.createElement('style');
        style.textContent = `
            #floating-language-widget {
                position: fixed;
                top: 20px;
                left: 50%;
                transform: translateX(-50%);
                z-index: 9999;
                background: #c8a2c8;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                font-family: 'Inter', sans-serif;
                min-width: 112px;
            }

            .language-toggle {
                display: flex;
                align-items: center;
                padding: 10px 15px;
                cursor: pointer;
                border-radius: 8px;
                transition: all 0.3s ease;
                background: #c8a2c8;
                color: white;
            }

            .language-toggle:hover {
                background: #0b5ed7;
            }

            .language-toggle .flag-icon {
                width: 20px;
                height: 15px;
                margin-right: 8px;
                border-radius: 2px;
            }

            .language-toggle .lang-code {
                font-weight: 600;
                margin-right: 8px;
                font-size: 14px;
            }

            .language-toggle i {
                font-size: 12px;
                transition: transform 0.3s ease;
            }

            .language-toggle.active i {
                transform: rotate(180deg);
            }

            .language-options {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: white;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                margin-top: 5px;
                opacity: 0;
                visibility: hidden;
                transform: translateY(-10px);
                transition: all 0.3s ease;
            }

            .language-options.show {
                opacity: 1;
                visibility: visible;
                transform: translateY(0);
            }

            .language-option {
                display: flex;
                align-items: center;
                padding: 12px 15px;
                cursor: pointer;
                transition: background-color 0.2s ease;
                border-radius: 8px;
                margin: 2px;
            }

            .language-option:hover {
                background-color: #f8f9fa;
            }

            .language-option.active {
                background-color: #e3f2fd;
                color: #0d6efd;
            }

            .language-option .flag-icon {
                width: 20px;
                height: 15px;
                margin-right: 10px;
                border-radius: 2px;
            }

            .language-option span {
                font-size: 14px;
                font-weight: 500;
            }

            @media (max-width: 768px) {
                #floating-language-widget {
                    top: 10px;
                    right: 10px;
                    min-width: 100px;
                }
                
                .language-toggle {
                    padding: 8px 12px;
                }
                
                .language-option {
                    padding: 10px 12px;
                }
            }
        `;

        document.head.appendChild(style);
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

    updateWidget() {
        const toggle = document.getElementById('languageToggle');
        const flagIcon = toggle.querySelector('.flag-icon');
        const langCode = toggle.querySelector('.lang-code');
        
        flagIcon.src = `https://flagcdn.com/w20/${this.currentLang === 'fr' ? 'fr' : 'gb'}.png`;
        flagIcon.alt = this.currentLang === 'fr' ? 'Français' : 'English';
        langCode.textContent = this.currentLang.toUpperCase();
        
        // Update active state
        document.querySelectorAll('.language-option').forEach(option => {
            option.classList.toggle('active', option.dataset.lang === this.currentLang);
        });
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

        // Update main content based on language
        this.updateMainContent();
    }

    updateMainContent() {
        const heroTitle = document.querySelector('.hero-section h1');
        const heroSubtitle = document.querySelector('.hero-section .lead');
        
        if (heroTitle && heroSubtitle) {
            // Check if we're on legal page
            const isLegalPage = window.location.pathname.includes('legal.html');
            
            if (isLegalPage) {
                if (this.currentLang === 'fr') {
                    heroTitle.textContent = 'Légal et Conformité';
                    heroSubtitle.textContent = 'Notre engagement envers la transparence, la sécurité et votre confidentialité.';
                } else {
                    heroTitle.textContent = 'Legal & Compliance';
                    heroSubtitle.textContent = 'Our commitment to transparency, security, and your privacy.';
                }
            } else {
                // Homepage content
                if (this.currentLang === 'fr') {
                    heroTitle.textContent = 'Votre Argent, Votre Façon. En Sécurité.';
                    heroSubtitle.textContent = 'Découvrez une banque en ligne vraiment flexible, intuitive et sécurisée, conçue pour la vie moderne. Rejoignez SecureBank dès aujourd\'hui !';
                } else {
                    heroTitle.textContent = 'Your Money, Your Way. Securely.';
                    heroSubtitle.textContent = 'Experience truly flexible, intuitive, and secure online banking designed for modern life. Join SecureBank today!';
                }
            }
        }
    }
}

// Initialize the widget when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new FloatingLanguageWidget();
});