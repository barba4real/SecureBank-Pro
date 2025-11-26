// SecureBank Verified Badge
class SecureBankBadge {
    constructor() {
        this.init();
    }

    init() {
        this.createBadge();
    }

    createBadge() {
        const badge = document.createElement('div');
        badge.id = 'securebank-verified-badge';
        badge.innerHTML = `
            <div class="badge-content">
                <div class="badge-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="badge-text">
                    <div class="badge-title">SecureBank</div>
                    <div class="badge-subtitle">Verified</div>
                </div>
            </div>
        `;

        const style = document.createElement('style');
        style.textContent = `
            #securebank-verified-badge {
                position: fixed;
                bottom: 20px;
                right: 20px;
                z-index: 9998;
                background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                border-radius: 50px;
                box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
                padding: 12px 20px;
                cursor: pointer;
                transition: all 0.3s ease;
                animation: pulse 2s infinite;
            }

            #securebank-verified-badge:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
            }

            .badge-content {
                display: flex;
                align-items: center;
                color: white;
                font-family: 'Inter', sans-serif;
            }

            .badge-icon {
                margin-right: 10px;
                font-size: 20px;
            }

            .badge-text {
                display: flex;
                flex-direction: column;
                line-height: 1.2;
            }

            .badge-title {
                font-weight: 700;
                font-size: 14px;
            }

            .badge-subtitle {
                font-weight: 500;
                font-size: 12px;
                opacity: 0.9;
            }

            @keyframes pulse {
                0% {
                    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
                }
                50% {
                    box-shadow: 0 4px 20px rgba(40, 167, 69, 0.5);
                }
                100% {
                    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
                }
            }

            @media (max-width: 768px) {
                #securebank-verified-badge {
                    bottom: 15px;
                    right: 15px;
                    padding: 10px 16px;
                }
                
                .badge-icon {
                    font-size: 18px;
                    margin-right: 8px;
                }
                
                .badge-title {
                    font-size: 13px;
                }
                
                .badge-subtitle {
                    font-size: 11px;
                }
            }
        `;

        document.head.appendChild(style);
        document.body.appendChild(badge);

        badge.addEventListener('click', () => {
            this.showSecurityInfo();
        });
    }

    showSecurityInfo() {
        const modal = document.createElement('div');
        modal.id = 'security-info-modal';
        modal.innerHTML = `
            <div class="modal-overlay">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3><i class="fas fa-shield-alt me-2"></i>SecureBank Security</h3>
                        <button class="close-btn" onclick="this.closest('#security-info-modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="security-feature">
                            <i class="fas fa-lock text-success"></i>
                            <div>
                                <strong>256-bit SSL Encryption</strong>
                                <p>Your connection is secured with bank-grade encryption</p>
                            </div>
                        </div>
                        <div class="security-feature">
                            <i class="fas fa-user-shield text-success"></i>
                            <div>
                                <strong>Multi-Factor Authentication</strong>
                                <p>Additional security layers protect your account</p>
                            </div>
                        </div>
                        <div class="security-feature">
                            <i class="fas fa-eye text-success"></i>
                            <div>
                                <strong>24/7 Monitoring</strong>
                                <p>Continuous fraud detection and prevention</p>
                            </div>
                        </div>
                        <div class="security-feature">
                            <i class="fas fa-certificate text-success"></i>
                            <div>
                                <strong>Regulatory Compliance</strong>
                                <p>Fully compliant with EU banking regulations</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        const modalStyle = document.createElement('style');
        modalStyle.textContent = `
            #security-info-modal {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 10000;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .modal-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(5px);
            }

            .modal-content {
                position: relative;
                background: white;
                border-radius: 15px;
                max-width: 500px;
                width: 90%;
                max-height: 80vh;
                overflow-y: auto;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            }

            .modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20px;
                border-bottom: 1px solid #eee;
                background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                color: white;
                border-radius: 15px 15px 0 0;
            }

            .modal-header h3 {
                margin: 0;
                font-size: 18px;
            }

            .close-btn {
                background: none;
                border: none;
                color: white;
                font-size: 18px;
                cursor: pointer;
                padding: 5px;
                border-radius: 50%;
                transition: background 0.3s ease;
            }

            .close-btn:hover {
                background: rgba(255, 255, 255, 0.2);
            }

            .modal-body {
                padding: 20px;
            }

            .security-feature {
                display: flex;
                align-items: flex-start;
                margin-bottom: 20px;
                padding: 15px;
                border-radius: 10px;
                background: #f8f9fa;
            }

            .security-feature i {
                font-size: 24px;
                margin-right: 15px;
                margin-top: 5px;
            }

            .security-feature strong {
                display: block;
                margin-bottom: 5px;
                color: #333;
            }

            .security-feature p {
                margin: 0;
                color: #666;
                font-size: 14px;
            }
        `;

        document.head.appendChild(modalStyle);
        document.body.appendChild(modal);

        modal.addEventListener('click', (e) => {
            if (e.target === modal || e.target.classList.contains('modal-overlay')) {
                modal.remove();
                modalStyle.remove();
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new SecureBankBadge();
});