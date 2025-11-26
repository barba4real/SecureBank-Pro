# SMS Integration Guide - Token Communication Service v3.0

## Overview
The Token Communication Service has been upgraded to support both Email and SMS delivery for transfer tokens. This provides customers with multiple options to receive their authorization tokens securely.

## Features

### Multi-Channel Communication
- **Email Service**: Professional HTML email templates with rich formatting
- **SMS Service**: Concise text messages optimized for mobile devices
- **Unified Interface**: Single management dashboard for both channels
- **Provider Management**: Support for multiple SMS providers

### Supported SMS Providers
1. **Twilio** - Global SMS provider with high reliability
2. **Nexmo/Vonage** - International SMS gateway
3. **Clickatell** - Enterprise SMS platform
4. **TextLocal** - Regional SMS provider

### Database Schema

#### SMS API Settings Table
```sql
CREATE TABLE IF NOT EXISTS sms_api_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    provider VARCHAR(50) NOT NULL,
    api_key TEXT NOT NULL,
    api_secret TEXT,
    sender_id VARCHAR(20),
    is_active BOOLEAN DEFAULT 0,
    rate_limit_per_minute INT DEFAULT 60,
    monthly_limit INT DEFAULT 1000,
    current_month_usage INT DEFAULT 0,
    last_usage_reset DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### SMS Delivery Log Table
```sql
CREATE TABLE IF NOT EXISTS sms_delivery_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_log_id INT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    message_content TEXT NOT NULL,
    provider VARCHAR(50) NOT NULL,
    delivery_status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    provider_response TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_transfer_log (transfer_log_id),
    INDEX idx_phone (phone_number),
    INDEX idx_status (delivery_status),
    INDEX idx_sent_date (DATE(sent_at))
);
```

## Implementation

### Files Modified/Created

#### 1. token_email_delivery.php (Renamed to Token Communication Service)
- **TokenCommunicationService Class**: Upgraded from TokenEmailDeliveryService
- **New Methods**:
  - `sendTokenSMS()` - Main SMS sending function
  - `getSMSSettings()` - Retrieve active SMS provider configuration
  - `formatSMSMessage()` - Format token data into SMS message
  - `sendSMS()` - Router for different SMS providers
  - `sendTwilioSMS()` - Twilio API integration
  - `sendNexmoSMS()` - Nexmo/Vonage API integration
  - `sendClickatellSMS()` - Clickatell API integration
  - `sendTextLocalSMS()` - TextLocal API integration
  - `logSMSDelivery()` - Log SMS delivery attempts
  - `getSMSDeliveryStats()` - SMS statistics
  - `getCommunicationStats()` - Combined email + SMS statistics
  - `getTransferLogData()` - Fetch transfer data for both channels

#### 2. sms_api_settings.php (New File)
- **SMSSettingsManager Class**: Complete SMS provider management
- **Features**:
  - Provider configuration forms (Twilio, Nexmo, Clickatell, TextLocal)
  - Encrypted credential storage
  - Rate limiting configuration
  - Connection testing
  - Usage monitoring
  - Provider switching

#### 3. transactions.php (Updated Interface)
- **Multi-Tab Interface**: Email, SMS, and Settings tabs
- **Enhanced Modal**: "Token Communication Service" with tabbed navigation
- **Statistics Dashboard**: Separate stats for email and SMS
- **Form Handlers**: Both email and SMS sending forms
- **JavaScript Functions**:
  - `loadCommunicationStats()` - Load combined statistics
  - `loadEmailStats()` - Email-specific statistics
  - `loadSMSStats()` - SMS-specific statistics
  - SMS form submission handler

## Usage Instructions

### Setting Up SMS Service

1. **Access SMS Settings**:
   - Go to transactions.php
   - Click "Token Communication" button
   - Select "Settings" tab
   - Click "Manage SMS Settings" button

2. **Configure SMS Provider**:
   - Choose your SMS provider (Twilio, Nexmo, Clickatell, or TextLocal)
   - Enter API credentials (API Key, Secret, Sender ID)
   - Set rate limits and monthly limits
   - Test the connection
   - Activate the provider

3. **Provider-Specific Setup**:

   **Twilio**:
   - API Key: Account SID from Twilio Console
   - API Secret: Auth Token from Twilio Console
   - Sender ID: Twilio phone number (e.g., +1234567890)

   **Nexmo/Vonage**:
   - API Key: API Key from Vonage Dashboard
   - API Secret: API Secret from Vonage Dashboard
   - Sender ID: Approved sender name or phone number

   **Clickatell**:
   - API Key: API Key from Clickatell Platform
   - Sender ID: Approved sender name (optional)

   **TextLocal**:
   - API Key: API Key from TextLocal account
   - Sender ID: 6-character sender name

### Sending Token SMS

1. **Via Transactions Interface**:
   - Open "Token Communication" modal
   - Go to "SMS Service" tab
   - Enter Transfer Log ID
   - Add custom message (optional)
   - Click "Send SMS"

2. **Via API**:
   ```javascript
   fetch('token_email_delivery.php', {
       method: 'POST',
       headers: { 'Content-Type': 'application/json' },
       body: JSON.stringify({
           action: 'send_token_sms',
           transfer_log_id: '123',
           custom_message: 'Urgent: Please use this token immediately'
       })
   })
   ```

### Monitoring and Statistics

- **Real-time Stats**: View email and SMS statistics in the dashboard
- **Delivery Logs**: All SMS attempts are logged with provider responses
- **Rate Limiting**: Automatic rate limiting prevents API quota exceed
- **Usage Tracking**: Monitor monthly SMS usage across all providers

## Security Features

### Credential Protection
- API credentials are encrypted in database
- Sensitive fields masked in management interface
- Secure credential validation during testing

### Rate Limiting
- Per-minute rate limiting to prevent API abuse
- Monthly usage tracking with configurable limits
- Automatic reset of usage counters

### Message Security
- Token messages contain minimal information
- Phone numbers validated and logged
- Delivery status tracking for audit purposes

## Error Handling

### Common Issues and Solutions

1. **"SMS service not configured"**
   - Ensure SMS provider is set up and activated
   - Check API credentials are correctly entered
   - Verify provider connection test passes

2. **"Customer phone number not available"**
   - Ensure customer has phone number in their profile
   - Check phone number format and validity

3. **Provider-specific errors**:
   - **Twilio**: Check Account SID and Auth Token validity
   - **Nexmo**: Verify API key/secret and account balance
   - **Clickatell**: Check API key and account credits
   - **TextLocal**: Verify API key and sender ID approval

### API Response Codes
- `success: true` - SMS sent successfully
- `success: false` - SMS failed to send (check message for details)

## Best Practices

### SMS Message Guidelines
- Keep messages concise and clear
- Include essential information only (token, amount, expiry)
- Avoid special characters that may cause encoding issues
- Test messages with different providers

### Provider Management
- Configure multiple providers for redundancy
- Monitor usage to avoid quota limits
- Regularly test provider connections
- Keep API credentials secure and updated

### Security Recommendations
- Use HTTPS for all API communications
- Implement IP whitelisting where possible
- Monitor delivery logs for unusual patterns
- Regularly rotate API credentials

## API Endpoints

### Available Actions
- `send_token_email` - Send token via email
- `send_token_sms` - Send token via SMS
- `get_transfer_logs` - Get transfer logs for communication
- `get_email_stats` - Get email delivery statistics
- `get_sms_stats` - Get SMS delivery statistics
- `get_communication_stats` - Get combined statistics

### Response Format
```json
{
    "success": true|false,
    "message": "Status message",
    "data": { ... }
}
```

## Troubleshooting

### Debug Mode
Enable debug logging by adding to your PHP configuration:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Log Files
- SMS delivery attempts: `sms_delivery_log` table
- PHP errors: Check server error logs
- Provider responses: Stored in `provider_response` field

### Testing
Use the connection test feature in SMS settings to verify:
- API credentials are correct
- Provider service is available
- Account has sufficient credits/balance
- Sender ID is approved (where required)

## Future Enhancements

### Planned Features
- WhatsApp Business API integration
- Template message support for compliance
- Delivery receipt processing
- Advanced analytics and reporting
- Multi-language message templates
- Scheduled message sending
- Bulk token distribution

### Integration Possibilities
- Customer preference management (email vs SMS)
- Fallback messaging (try SMS if email fails)
- Two-factor authentication integration
- Push notification support
- Integration with customer support systems

---

**Token Communication Service v3.0** - Comprehensive multi-channel token delivery solution for EurosBanks