<?php
/**
 * Service Email Professionnel
 * Supporte Gmail, Yahoo, Outlook, et configurations SMTP personnalisées
 */

class ProfessionalEmailService {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $smtp_secure;
    private $from_email;
    private $from_name;
    private $provider;
    
    // Préréglages de configuration SMTP
    private $smtp_configs = [
        'gmail' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'yahoo' => [
            'host' => 'smtp.mail.yahoo.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'outlook' => [
            'host' => 'smtp-mail.outlook.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'hotmail' => [
            'host' => 'smtp-mail.outlook.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'custom' => [
            'host' => '',
            'port' => 587,
            'secure' => 'tls'
        ]
    ];
    
    public function __construct($provider = 'gmail') {
        $this->provider = $provider;
        $this->loadConfiguration();
    }
    
    /**
     * Charger la configuration SMTP depuis la base de données ou fichier de config
     */
    private function loadConfiguration() {
        // Pour l'instant, utilisation de variables d'environnement ou codé en dur pour la démo
        // En production, cela devrait venir des paramètres de base de données chiffrés
        
        if (isset($this->smtp_configs[$this->provider])) {
            $config = $this->smtp_configs[$this->provider];
            $this->smtp_host = $config['host'];
            $this->smtp_port = $config['port'];
            $this->smtp_secure = $config['secure'];
        }
        
        // Ces paramètres devraient être chargés depuis une configuration sécurisée
        $this->smtp_username = $_ENV['SMTP_USERNAME'] ?? 'votre-email@gmail.com';
        $this->smtp_password = $_ENV['SMTP_PASSWORD'] ?? 'votre-mot-de-passe-app';
        $this->from_email = $_ENV['FROM_EMAIL'] ?? 'noreply@eurosbank.com';
        $this->from_name = $_ENV['FROM_NAME'] ?? 'Service Client EurosBank';
    }
    
    /**
     * Envoyer un email professionnel en utilisant la fonction mail() intégrée de PHP
     * En production, utiliser PHPMailer ou une bibliothèque SMTP similaire
     */
    public function sendEmail($to_email, $to_name, $subject, $body, $is_html = true) {
        try {
            // En-têtes d'email professionnels
            $headers = [];
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = $is_html ? 'Content-type: text/html; charset=UTF-8' : 'Content-type: text/plain; charset=UTF-8';
            $headers[] = "From: {$this->from_name} <{$this->from_email}>";
            $headers[] = "Reply-To: {$this->from_email}";
            $headers[] = "X-Mailer: Service Email EurosBank";
            $headers[] = "X-Priority: 3"; // Priorité normale
            
            // Ajouter des en-têtes de sécurité
            $headers[] = "X-Content-Type-Options: nosniff";
            $headers[] = "X-Frame-Options: DENY";
            
            // Formater le destinataire
            $to = $to_name ? "{$to_name} <{$to_email}>" : $to_email;
            
            // Envoyer l'email
            $success = mail($to, $subject, $body, implode("\r\n", $headers));
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Email envoyé avec succès',
                    'recipient' => $to_email
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Échec de l\'envoi de l\'email',
                    'error' => 'La fonction mail a retourné false'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Échec de l\'envoi de l\'email',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Générer un modèle d'email HTML professionnel
     */
    public function generateHtmlTemplate($customer_name, $transaction_details, $custom_message = '') {
        $html = '
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autorisation de Virement Requise</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            line-height: 1.6; 
            color: #333; 
            max-width: 600px; 
            margin: 0 auto; 
            padding: 20px; 
        }
        .header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 20px; 
            text-align: center; 
            border-radius: 8px 8px 0 0; 
        }
        .content { 
            background: #f8f9fa; 
            padding: 30px; 
            border-left: 1px solid #dee2e6; 
            border-right: 1px solid #dee2e6; 
        }
        .footer { 
            background: #343a40; 
            color: #adb5bd; 
            padding: 20px; 
            text-align: center; 
            font-size: 12px; 
            border-radius: 0 0 8px 8px; 
        }
        .transaction-box { 
            background: white; 
            border: 1px solid #dee2e6; 
            border-radius: 6px; 
            padding: 20px; 
            margin: 20px 0; 
        }
        .security-notice { 
            background: #fff3cd; 
            border: 1px solid #ffeaa7; 
            border-radius: 6px; 
            padding: 15px; 
            margin: 20px 0; 
        }
        .btn { 
            display: inline-block; 
            padding: 12px 24px; 
            background: #007bff; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: bold; 
        }
        .token { 
            background: #28a745; 
            color: white; 
            padding: 8px 16px; 
            border-radius: 4px; 
            font-family: monospace; 
            font-size: 18px; 
            font-weight: bold; 
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>🏦 EurosBank</h2>
        <p>Autorisation de Virement Requise</p>
    </div>
    
    <div class="content">
        <h3>Cher/Chère ' . htmlspecialchars($customer_name) . ',</h3>
        <p>Nous espérons que ce message vous trouve en bonne santé.</p>
        
        <h4>🔐 AUTORISATION DE VIREMENT REQUISE</h4>
        <p>Nous vous écrivons pour vous informer d\'un virement en attente depuis votre compte qui nécessite votre autorisation :</p>
        
        <div class="transaction-box">
            <h5>📋 Détails de la Transaction</h5>
            <table style="width: 100%; border-collapse: collapse;">
                <tr><td style="padding: 5px; font-weight: bold;">ID Transaction :</td><td style="padding: 5px;"><code>' . htmlspecialchars($transaction_details['transaction_id']) . '</code></td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Montant :</td><td style="padding: 5px; color: #28a745; font-weight: bold;">€' . htmlspecialchars($transaction_details['amount']) . '</td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Bénéficiaire :</td><td style="padding: 5px;">' . htmlspecialchars($transaction_details['beneficiary_name'] ?? 'Compte Externe') . '</td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Référence :</td><td style="padding: 5px;">' . htmlspecialchars($transaction_details['reference'] ?? 'N/A') . '</td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Date d\'Exécution :</td><td style="padding: 5px;">' . htmlspecialchars($transaction_details['execution_date'] ?? 'Dès autorisation') . '</td></tr>
            </table>
        </div>';
        
        if (!empty($transaction_details['transfer_token'])) {
            $html .= '
        <div style="text-align: center; margin: 20px 0;">
            <p><strong>Votre Token d\'Autorisation :</strong></p>
            <div class="token">' . htmlspecialchars($transaction_details['transfer_token']) . '</div>
            <p style="font-size: 12px; color: #666;">Veuillez utiliser ce token dans votre portail bancaire sécurisé</p>
        </div>';
        }
        
        if (!empty($custom_message)) {
            $html .= '<div style="background: #e9ecef; padding: 15px; border-radius: 6px; margin: 20px 0;">
                <h5>💬 Message Supplémentaire</h5>
                <p>' . nl2br(htmlspecialchars($custom_message)) . '</p>
            </div>';
        }
        
        $html .= '
        <div class="security-notice">
            <h5>⚠️ AVIS DE SÉCURITÉ IMPORTANT</h5>
            <ul>
                <li>Ne partagez jamais vos codes d\'autorisation avec qui que ce soit</li>
                <li>Vérifiez tous les détails de la transaction avant autorisation</li>
                <li>Contactez-nous immédiatement si vous n\'avez pas initié ce virement</li>
            </ul>
            <p><strong>Pour votre sécurité, cette autorisation expire dans 24 heures.</strong></p>
        </div>
        
        <p>Si vous avez des questions ou des préoccupations, n\'hésitez pas à contacter notre équipe de service client.</p>
        <p>Cordialement,<br><strong>Équipe Service Client EurosBank</strong></p>
    </div>
    
    <div class="footer">
        <p>Ceci est un message automatisé d\'EurosBank. Veuillez ne pas répondre à cet email.</p>
        <p>Pour le support, visitez notre site web ou appelez notre ligne de service client.</p>
        <p>&copy; 2025 EurosBank. Tous droits réservés.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Envoyer un email d'autorisation de virement
     */
    public function sendTransferAuthorizationEmail($recipient_email, $recipient_name, $transaction_details, $custom_message = '') {
        $subject = "Autorisation de Virement Requise - Transaction #{$transaction_details['transaction_id']}";
        
        // Générer l'email HTML
        $html_body = $this->generateHtmlTemplate($recipient_name, $transaction_details, $custom_message);
        
        // Générer la version texte brut
        $text_body = $this->generateTextTemplate($recipient_name, $transaction_details, $custom_message);
        
        // Envoyer l'email HTML
        return $this->sendEmail($recipient_email, $recipient_name, $subject, $html_body, true);
    }
    
    /**
     * Générer un modèle d'email en texte brut
     */
    private function generateTextTemplate($customer_name, $transaction_details, $custom_message = '') {
        $text = "Cher/Chère {$customer_name},\n\n";
        $text .= "Nous espérons que ce message vous trouve en bonne santé.\n\n";
        $text .= "AUTORISATION DE VIREMENT REQUISE\n\n";
        $text .= "Nous vous écrivons pour vous informer d'un virement en attente depuis votre compte qui nécessite votre autorisation :\n\n";
        $text .= "Détails de la Transaction :\n";
        $text .= "• ID Transaction : {$transaction_details['transaction_id']}\n";
        $text .= "• Montant : €{$transaction_details['amount']}\n";
        $text .= "• Bénéficiaire : " . ($transaction_details['beneficiary_name'] ?? 'Compte Externe') . "\n";
        $text .= "• Référence : " . ($transaction_details['reference'] ?? 'N/A') . "\n";
        $text .= "• Date d'Exécution : " . ($transaction_details['execution_date'] ?? 'Dès autorisation') . "\n\n";
        
        if (!empty($transaction_details['transfer_token'])) {
            $text .= "Votre token d'autorisation est : {$transaction_details['transfer_token']}\n\n";
        }
        
        if (!empty($custom_message)) {
            $text .= "Message Supplémentaire :\n{$custom_message}\n\n";
        }
        
        $text .= "AVIS DE SÉCURITÉ IMPORTANT :\n";
        $text .= "• Ne partagez jamais vos codes d'autorisation avec qui que ce soit\n";
        $text .= "• Vérifiez tous les détails de la transaction avant autorisation\n";
        $text .= "• Contactez-nous immédiatement si vous n'avez pas initié ce virement\n\n";
        $text .= "Pour votre sécurité, cette autorisation expire dans 24 heures.\n\n";
        $text .= "Si vous avez des questions ou des préoccupations, n'hésitez pas à contacter notre équipe de service client.\n\n";
        $text .= "Cordialement,\nÉquipe Service Client EurosBank\n\n";
        $text .= "---\n";
        $text .= "Ceci est un message automatisé d'EurosBank. Veuillez ne pas répondre à cet email.\n";
        $text .= "Pour le support, visitez notre site web ou appelez notre ligne de service client.";
        
        return $text;
    }
}
?>