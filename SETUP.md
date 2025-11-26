# EurosBnks Setup Guide

## Quick Start Installation

### 1. Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher  
- Web server (Apache/Nginx)
- SSL certificate (production)

### 2. Clone Repository
```bash
git clone https://github.com/barba4real/EurosBnks.git
cd EurosBnks
```

### 3. Database Setup

#### Create Database
```sql
CREATE DATABASE eurosbnks_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### Import Schema
```bash
mysql -u username -p eurosbnks_db < database/schema.sql
```

### 4. Configuration

#### Database Connection
1. Copy `backend/db_connect.sample.php` to `backend/db_connect.php`
2. Update database credentials:
```php
private $host = 'localhost';
private $dbname = 'eurosbnks_db';
private $username = 'your_username';
private $password = 'your_password';
```

#### Security Configuration
1. Copy `backend/security_config.sample.php` to `backend/security_config.php`
2. Update security settings:
```php
define('ENCRYPTION_KEY', 'your-32-character-encryption-key');
define('SESSION_TIMEOUT', 1800);
define('MAX_LOGIN_ATTEMPTS', 3);
```

### 5. File Permissions
```bash
chmod 755 uploads/
chmod 644 backend/db_connect.php
chmod 644 backend/security_config.php
```

### 6. Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Security Headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
```

#### Nginx
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl;
    server_name yourdomain.com;
    
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    
    root /path/to/EurosBnks;
    index index.html index.php;
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
    }
}
```

## 🔐 Security Setup

### 1. SSL Certificate
- Install SSL certificate for HTTPS
- Configure automatic HTTP to HTTPS redirect
- Test SSL configuration

### 2. Database Security
- Create dedicated database user with minimal privileges
- Enable MySQL SSL connections
- Regular database backups

### 3. File Security
- Secure uploads directory outside web root
- Implement file type validation
- Set proper file permissions

### 4. Application Security
- Change default admin credentials
- Enable two-factor authentication
- Configure session security

## 🌍 Multi-Language Configuration

### Language Files
Each language has its own directory:
- `/en/` - English
- `/fr/` - French  
- `/de/` - German
- etc.

### Adding New Language
1. Create new language directory
2. Copy files from `/en/` directory
3. Translate content
4. Update language detection in `index.html`

## 📊 Admin Setup

### Default Admin Access
- URL: `/console/`
- Create admin user via setup script
- Configure admin permissions

### Admin Features
- Customer management
- Transaction monitoring
- System configuration
- Security settings

## 🧪 Testing

### Local Testing
```bash
# Test database connection
php backend/test_connection.php

# Test security features
php backend/test_security.php

# Test file uploads
php backend/test_uploads.php
```

### Production Checklist
- [ ] SSL certificate installed
- [ ] Database credentials secured
- [ ] File permissions set correctly
- [ ] Admin account created
- [ ] Backup system configured
- [ ] Monitoring enabled
- [ ] Security headers configured

## 🚀 Production Deployment

### Environment Variables
```bash
export DB_HOST="your_db_host"
export DB_NAME="eurosbnks_production"
export DB_USER="production_user"
export DB_PASS="secure_password"
export ENCRYPTION_KEY="production_encryption_key"
```

### Performance Optimization
- Enable PHP OPcache
- Configure MySQL query cache
- Set up CDN for static assets
- Enable gzip compression

### Monitoring
- Set up error logging
- Configure performance monitoring
- Enable security alerts
- Database health checks

## 📞 Support

For setup assistance:
- **Email:** [daveoluwafemi6@gmail.com](mailto:daveoluwafemi6@gmail.com)
- **GitHub Issues:** [Create Issue](https://github.com/barba4real/EurosBnks/issues)
- **Documentation:** See README.md for detailed features

## 🔧 Troubleshooting

### Common Issues

**Database Connection Failed**
- Check database credentials
- Verify MySQL service is running
- Check firewall settings

**File Upload Errors**
- Check directory permissions
- Verify PHP upload limits
- Check disk space

**Session Issues**
- Clear browser cache
- Check session configuration
- Verify SSL setup

**Multi-language Not Working**
- Check language file permissions
- Verify language detection script
- Clear browser cache

---

**Need custom setup or modifications?** Contact Dave Oluwafemi for professional development services.