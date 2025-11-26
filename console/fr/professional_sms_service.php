<?php
/**
 * Service SMS Professionnel en Masse
 * Supporte plusieurs fournisseurs SMS : Twilio, MessageBird, Nexmo, AWS SNS
 */

class ProfessionalSMSService {
    private $provider;
    private $api_key;
    private $api_secret;
    private $sender_id;
    private $base_url;
    
    // Configurations des fournisseurs SMS
    private $sms_providers = [
        'twilio' => [
            'base_url' => 'https://api.twilio.com/2010-04-01',
            'auth_type' => 'basic'
        ],
        'messagebird' => [
            'base_url' => 'https://rest.messagebird.com',
            'auth_type' => 'bearer'
        ],
        'nexmo' => [
            'base_url' => 'https://rest.nexmo.com/sms/json',
            'auth_type' => 'key_secret'
        ],
        'aws_sns' => [
            'base_url' => 'https://sns.amazonaws.com',
            'auth_type' => 'aws_signature'
        ],
        'demo' => [
            'base_url' => 'demo',
            'auth_type' => 'none'
        ]
    ];
    
    public function __construct($provider = 'demo') {
        $this->provider = $provider;
        $this->loadConfiguration();
    }
    
    /**
     * Charger la configuration du fournisseur SMS
     */
    private function loadConfiguration() {
        // En production, ces paramètres devraient venir de la base de données chiffrée ou des variables d'environnement
        switch ($this->provider) {
            case 'twilio':
                $this->api_key = $_ENV['TWILIO_ACCOUNT_SID'] ?? 'demo_account_sid';
                $this->api_secret = $_ENV['TWILIO_AUTH_TOKEN'] ?? 'demo_auth_token';
                $this->sender_id = $_ENV['TWILIO_PHONE_NUMBER'] ?? '+1234567890';
                break;
                
            case 'messagebird':
                $this->api_key = $_ENV['MESSAGEBIRD_API_KEY'] ?? 'demo_api_key';
                $this->sender_id = $_ENV['MESSAGEBIRD_SENDER'] ?? 'EurosBank';
                break;
                
            case 'nexmo':
                $this->api_key = $_ENV['NEXMO_API_KEY'] ?? 'demo_key';
                $this->api_secret = $_ENV['NEXMO_API_SECRET'] ?? 'demo_secret';
                $this->sender_id = $_ENV['NEXMO_SENDER'] ?? 'EurosBank';
                break;
                
            case 'aws_sns':
                $this->api_key = $_ENV['AWS_ACCESS_KEY_ID'] ?? 'demo_access_key';
                $this->api_secret = $_ENV['AWS_SECRET_ACCESS_KEY'] ?? 'demo_secret_key';
                $this->sender_id = $_ENV['AWS_SNS_SENDER'] ?? 'EurosBank';
                break;
                
            default: // demo
                $this->api_key = 'demo_key';
                $this->api_secret = 'demo_secret';
                $this->sender_id = 'EurosBank';
                break;
        }
        
        if (isset($this->sms_providers[$this->provider])) {
            $this->base_url = $this->sms_providers[$this->provider]['base_url'];
        }
    }
    
    /**
     * Envoyer un SMS unique
     */
    public function sendSMS($phone, $message, $message_type = 'transactional') {
        try {
            // Valider le numéro de téléphone
            $phone = $this->formatPhoneNumber($phone);
            if (!$phone) {
                throw new Exception('Format de numéro de téléphone invalide');
            }
            
            // Valider le message
            if (empty($message)) {
                throw new Exception('Le message ne peut pas être vide');
            }
            
            if (strlen($message) > 1600) {
                throw new Exception('Message trop long. Maximum 1600 caractères autorisés.');
            }
            
            switch ($this->provider) {
                case 'twilio':
                    return $this->sendViaTwilio($phone, $message);
                    
                case 'messagebird':
                    return $this->sendViaMessageBird($phone, $message);
                    
                case 'nexmo':
                    return $this->sendViaNexmo($phone, $message);
                    
                case 'aws_sns':
                    return $this->sendViaAWSSNS($phone, $message);
                    
                default: // demo
                    return $this->sendViaDemo($phone, $message);
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'provider' => $this->provider
            ];
        }
    }
    
    /**
     * Envoyer des SMS en masse à plusieurs destinataires
     */
    public function sendBulkSMS($recipients, $message, $message_type = 'transactional') {
        $results = [];
        $successful = 0;
        $failed = 0;
        
        foreach ($recipients as $recipient) {
            $phone = $recipient['phone'] ?? $recipient;
            $name = $recipient['name'] ?? 'Client';
            
            // Personnaliser le message si le nom est fourni
            $personalized_message = str_replace('{name}', $name, $message);
            
            $result = $this->sendSMS($phone, $personalized_message, $message_type);
            
            $results[] = [
                'phone' => $phone,
                'name' => $name,
                'success' => $result['success'],
                'message_id' => $result['message_id'] ?? null,
                'error' => $result['error'] ?? null
            ];
            
            if ($result['success']) {
                $successful++;
            } else {
                $failed++;
            }
            
            // Ajouter un petit délai pour éviter la limitation de débit
            usleep(100000); // délai de 0,1 seconde
        }
        
        return [
            'success' => $successful > 0,
            'total_sent' => count($recipients),
            'successful' => $successful,
            'failed' => $failed,
            'results' => $results,
            'provider' => $this->provider
        ];
    }
    
    /**
     * Formater et valider le numéro de téléphone
     */
    private function formatPhoneNumber($phone) {
        // Supprimer tous les caractères non numériques sauf +
        $phone = preg_replace('/[^+\d]/', '', $phone);
        
        // Ajouter + si manquant et le numéro commence par un indicatif pays
        if (!str_starts_with($phone, '+')) {
            $phone = '+' . $phone;
        }
        
        // Validation de base - devrait être entre 10 et 15 chiffres
        if (strlen(preg_replace('/[^\d]/', '', $phone)) >= 10 && strlen(preg_replace('/[^\d]/', '', $phone)) <= 15) {
            return $phone;
        }
        
        return false;
    }
    
    /**
     * Envoyer via Twilio (implémentation de démonstration)
     */
    private function sendViaTwilio($phone, $message) {
        // Implémentation de démonstration - en production utiliser le SDK Twilio
        return [
            'success' => true,
            'message_id' => 'tw_' . uniqid(),
            'provider' => 'twilio',
            'cost' => '$0.0075',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Envoyer via MessageBird (implémentation de démonstration)
     */
    private function sendViaMessageBird($phone, $message) {
        // Implémentation de démonstration - en production utiliser le SDK MessageBird
        return [
            'success' => true,
            'message_id' => 'mb_' . uniqid(),
            'provider' => 'messagebird',
            'cost' => '€0.065',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Envoyer via Nexmo/Vonage (implémentation de démonstration)
     */
    private function sendViaNexmo($phone, $message) {
        // Implémentation de démonstration - en production utiliser le SDK Nexmo
        return [
            'success' => true,
            'message_id' => 'nx_' . uniqid(),
            'provider' => 'nexmo',
            'cost' => '$0.0072',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Envoyer via AWS SNS (implémentation de démonstration)
     */
    private function sendViaAWSSNS($phone, $message) {
        // Implémentation de démonstration - en production utiliser le SDK AWS
        return [
            'success' => true,
            'message_id' => 'aws_' . uniqid(),
            'provider' => 'aws_sns',
            'cost' => '$0.0065',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Envoi SMS de démonstration (pour les tests sans vrai fournisseur SMS)
     */
    private function sendViaDemo($phone, $message) {
        return [
            'success' => true,
            'message_id' => 'demo_' . uniqid(),
            'provider' => 'demo',
            'cost' => '$0.00',
            'segments' => ceil(strlen($message) / 160),
            'demo_note' => 'Ceci est un message de démonstration - aucun SMS réel n\'a été envoyé'
        ];
    }
    
    /**
     * Générer un modèle SMS professionnel pour l'autorisation de virement
     */
    public function generateTransferAuthSMSTemplate($customer_name, $transaction_details) {
        $template = "🏦 Alerte EurosBank\n\n";
        $template .= "Cher/Chère {$customer_name},\n\n";
        $template .= "Autorisation de virement requise :\n";
        $template .= "💰 Montant : €{$transaction_details['amount']}\n";
        $template .= "🆔 ID : {$transaction_details['transaction_id']}\n";
        
        if (!empty($transaction_details['transfer_token'])) {
            $template .= "🔐 Token : {$transaction_details['transfer_token']}\n";
        }
        
        $template .= "\nAutorisez dans votre app bancaire ou appelez-nous.\n";
        $template .= "⏰ Expire dans 24h\n\n";
        $template .= "Questions ? Contactez le service client.\n";
        $template .= "- Équipe EurosBank";
        
        return $template;
    }
    
    /**
     * Générer des SMS pour différents types de messages
     */
    public function generateSMSByType($type, $customer_name, $transaction_details) {
        switch ($type) {
            case 'urgent':
                return "🚨 URGENT - EurosBank\n\nCher/Chère {$customer_name},\n\nACTION IMMÉDIATE REQUISE pour virement €{$transaction_details['amount']}.\nID : {$transaction_details['transaction_id']}\n" . 
                       (!empty($transaction_details['transfer_token']) ? "Token : {$transaction_details['transfer_token']}\n" : "") .
                       "\nAutorisez MAINTENANT dans votre app. Expire bientôt !\nAppelez-nous si vous n'avez pas initié ceci.";
                       
            case 'high_value':
                return "🏦 Alerte Sécurité EurosBank\n\nCher/Chère {$customer_name},\n\nAutorisation virement haute valeur nécessaire :\n💰 €{$transaction_details['amount']}\n🆔 {$transaction_details['transaction_id']}\n" .
                       (!empty($transaction_details['transfer_token']) ? "🔐 {$transaction_details['transfer_token']}\n" : "") .
                       "\nVérification supplémentaire peut être requise.\nApp bancaire sécurisée ou service client.";
                       
            case 'reminder':
                return "⏰ Rappel EurosBank\n\nCher/Chère {$customer_name},\n\nVotre autorisation de virement expire bientôt :\n€{$transaction_details['amount']} | {$transaction_details['transaction_id']}\n" .
                       (!empty($transaction_details['transfer_token']) ? "Token : {$transaction_details['transfer_token']}\n" : "") .
                       "\nVeuillez autoriser dans votre app bancaire pour éviter l'annulation.";
                       
            default:
                return $this->generateTransferAuthSMSTemplate($customer_name, $transaction_details);
        }
    }
}
?>