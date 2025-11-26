// Floating Language Widget
class FloatingLanguageWidget {
    constructor() {
        this.languages = {
            en: { name: 'English', flag: 'gb' },
            fr: { name: 'Français', flag: 'fr' },
            de: { name: 'Deutsch', flag: 'de' },
            es: { name: 'Español', flag: 'es' },
            it: { name: 'Italiano', flag: 'it' },
            nl: { name: 'Nederlands', flag: 'nl' },
            pt: { name: 'Português', flag: 'pt' },
            pl: { name: 'Polski', flag: 'pl' },
            ru: { name: 'Русский', flag: 'ru' },
            sv: { name: 'Svenska', flag: 'se' },
            tr: { name: 'Türkçe', flag: 'tr' },
            hr: { name: 'Hrvatski', flag: 'hr' },
            el: { name: 'Ελληνικά', flag: 'gr' }
        };
        this.currentLang = this.getCurrentLanguage();
        this.init();
    }

    getCurrentLanguage() {
        const currentPath = window.location.pathname;
        const pathParts = currentPath.split('/');
        
        // Find language code in path
        for (const part of pathParts) {
            if (this.languages[part]) {
                return part;
            }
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
        
        const currentLangData = this.languages[this.currentLang];
        const optionsHtml = Object.entries(this.languages)
            .filter(([code]) => code !== this.currentLang)
            .map(([code, data]) => `
                <div class="language-option" data-lang="${code}">
                    <img src="https://flagcdn.com/w20/${data.flag}.png" alt="${data.name}" class="flag-icon">
                    <span>${data.name}</span>
                </div>
            `).join('');
        
        widget.innerHTML = `
            <div class="language-toggle" id="languageToggle">
                <img src="https://flagcdn.com/w20/${currentLangData.flag}.png" 
                     alt="${currentLangData.name}" 
                     class="flag-icon">
                <span class="lang-code">${this.currentLang.toUpperCase()}</span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="language-options" id="languageOptions">
                ${optionsHtml}
            </div>
        `;

        // Add CSS styles
        const style = document.createElement('style');
        style.textContent = `
            #floating-language-widget {
                position: fixed;
                top: 20px;
                right: 20px;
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
                    min-width: 80px;
                }
                
                .language-toggle {
                    padding: 6px 10px;
                }
                
                .language-option {
                    padding: 8px 10px;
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
        const pathParts = currentPath.split('/');
        const currentPage = pathParts.pop() || 'login.php';
        
        // Find the secured folder index
        const securedIndex = pathParts.findIndex(part => part === 'secured');
        
        if (securedIndex !== -1) {
            // Build new path: keep everything up to secured, add language folder, add page
            const basePath = pathParts.slice(0, securedIndex + 1).join('/');
            window.location.href = `${basePath}/${lang}/${currentPage}`;
        } else {
            // Fallback: relative navigation
            window.location.href = `../${lang}/${currentPage}`;
        }
    }

    updateWidget() {
        const toggle = document.getElementById('languageToggle');
        const flagIcon = toggle.querySelector('.flag-icon');
        const langCode = toggle.querySelector('.lang-code');
        const currentLangData = this.languages[this.currentLang];
        
        flagIcon.src = `https://flagcdn.com/w20/${currentLangData.flag}.png`;
        flagIcon.alt = currentLangData.name;
        langCode.textContent = this.currentLang.toUpperCase();
        
        // Update active state
        document.querySelectorAll('.language-option').forEach(option => {
            option.classList.toggle('active', option.dataset.lang === this.currentLang);
        });
    }

    updatePageLanguage() {
        // Update page title based on current language
        const titleTranslations = {
            en: 'SecureBank - Secure Online Banking',
            fr: 'SecureBank - Banque en ligne sécurisée',
            de: 'SecureBank - Sicheres Online-Banking',
            es: 'SecureBank - Banca en línea segura',
            it: 'SecureBank - Banking online sicuro',
            nl: 'SecureBank - Veilig internetbankieren',
            pt: 'SecureBank - Banco online seguro',
            pl: 'SecureBank - Bezpieczna bankowość internetowa',
            ru: 'SecureBank - Безопасный интернет-банкинг',
            sv: 'SecureBank - Säker internetbank',
            tr: 'SecureBank - Güvenli internet bankacılığı',
            hr: 'SecureBank - Sigurno internetsko bankarstvo',
            el: 'SecureBank - Ασφαλής διαδικτυακή τραπεζική'
        };
        
        if (titleTranslations[this.currentLang]) {
            document.title = titleTranslations[this.currentLang];
        }

        // Update navigation items with data-translate attribute
        const navItems = document.querySelectorAll('[data-translate]');
        navItems.forEach(item => {
            const key = item.dataset.translate;
            const translations = this.getTranslations();
            if (translations[this.currentLang] && translations[this.currentLang][key]) {
                item.textContent = translations[this.currentLang][key];
            }
        });

        // Update main content based on language
        this.updateMainContent();
    }
    
    getTranslations() {
        return {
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
            },
            de: {
                'welcome': 'Willkommen',
                'login': 'Anmelden',
                'register': 'Jetzt bewerben',
                'personal': 'Privat',
                'business': 'Geschäft',
                'about': 'Über uns',
                'help': 'Hilfe',
                'home': 'Startseite',
                'services': 'Dienstleistungen',
                'accounts': 'Konten',
                'contact': 'Kontakt'
            },
            es: {
                'welcome': 'Bienvenido',
                'login': 'Iniciar sesión',
                'register': 'Aplicar ahora',
                'personal': 'Personal',
                'business': 'Negocio',
                'about': 'Acerca de',
                'help': 'Ayuda',
                'home': 'Inicio',
                'services': 'Servicios',
                'accounts': 'Cuentas',
                'contact': 'Contacto'
            }
        };
    }

    updateMainContent() {
        const heroTitle = document.querySelector('.hero-section h1');
        const heroSubtitle = document.querySelector('.hero-section .lead');
        
        if (heroTitle && heroSubtitle) {
            // Check if we're on legal page
            const isLegalPage = window.location.pathname.includes('legal.html');
            
            if (isLegalPage) {
                // Legal page translations
                const legalTranslations = {
                    en: {
                        title: 'Legal & Compliance',
                        subtitle: 'Our commitment to transparency, security, and your privacy.'
                    },
                    fr: {
                        title: 'Légal et Conformité',
                        subtitle: 'Notre engagement envers la transparence, la sécurité et votre confidentialité.'
                    },
                    de: {
                        title: 'Recht und Compliance',
                        subtitle: 'Unser Engagement für Transparenz, Sicherheit und Ihren Datenschutz.'
                    },
                    es: {
                        title: 'Legal y Cumplimiento',
                        subtitle: 'Nuestro compromiso con la transparencia, la seguridad y su privacidad.'
                    },
                    it: {
                        title: 'Legale e Conformità',
                        subtitle: 'Il nostro impegno per la trasparenza, la sicurezza e la vostra privacy.'
                    },
                    nl: {
                        title: 'Juridisch en Compliance',
                        subtitle: 'Onze toewijding aan transparantie, veiligheid en uw privacy.'
                    },
                    pt: {
                        title: 'Legal e Conformidade',
                        subtitle: 'Nosso compromisso com transparência, segurança e sua privacidade.'
                    },
                    pl: {
                        title: 'Prawne i Zgodność',
                        subtitle: 'Nasze zobowiązanie do przejrzystości, bezpieczeństwa i Twojej prywatności.'
                    },
                    ru: {
                        title: 'Правовые вопросы и соответствие',
                        subtitle: 'Наша приверженность прозрачности, безопасности и вашей конфиденциальности.'
                    },
                    sv: {
                        title: 'Juridik och efterlevnad',
                        subtitle: 'Vårt engagemang för transparens, säkerhet och din integritet.'
                    },
                    tr: {
                        title: 'Hukuki ve Uyumluluk',
                        subtitle: 'Şeffaflık, güvenlik ve gizliliğinize olan bağlılığımız.'
                    },
                    hr: {
                        title: 'Pravni i usklađenost',
                        subtitle: 'Naša predanost transparentnosti, sigurnosti i vašoj privatnosti.'
                    },
                    el: {
                        title: 'Νομικά και Συμμόρφωση',
                        subtitle: 'Η δέσμευσή μας για διαφάνεια, ασφάλεια και το απόρρητό σας.'
                    }
                };
                
                if (legalTranslations[this.currentLang]) {
                    heroTitle.textContent = legalTranslations[this.currentLang].title;
                    heroSubtitle.textContent = legalTranslations[this.currentLang].subtitle;
                }
            } else {
                // Homepage translations
                const heroTranslations = {
                    en: {
                        title: 'Your Money, Your Way. Securely.',
                        subtitle: 'Experience truly flexible, intuitive, and secure online banking designed for modern life. Join SecureBank today!'
                    },
                    fr: {
                        title: 'Votre Argent, Votre Façon. En Sécurité.',
                        subtitle: 'Découvrez une banque en ligne vraiment flexible, intuitive et sécurisée, conçue pour la vie moderne. Rejoignez SecureBank dès aujourd\'hui !'
                    },
                    de: {
                        title: 'Ihr Geld, Ihr Weg. Sicher.',
                        subtitle: 'Erleben Sie wirklich flexibles, intuitives und sicheres Online-Banking für das moderne Leben. Werden Sie noch heute Mitglied bei SecureBank!'
                    },
                    es: {
                        title: 'Su Dinero, Su Manera. Seguro.',
                        subtitle: 'Experimente la banca en línea verdaderamente flexible, intuitiva y segura diseñada para la vida moderna. ¡Únase a SecureBank hoy!'
                    }
                };
                
                if (heroTranslations[this.currentLang]) {
                    heroTitle.textContent = heroTranslations[this.currentLang].title;
                    heroSubtitle.textContent = heroTranslations[this.currentLang].subtitle;
                }
            }
        }
    }
}

// Initialize the widget when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new FloatingLanguageWidget();
});