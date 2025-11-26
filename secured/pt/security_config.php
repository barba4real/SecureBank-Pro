<?php
/**
 * Security Configuration for SecureBank
 * Handles Content Security Policy and other security headers
 */

class SecurityConfig {
    
    /**
     * Set secure headers including CSP
     * @param bool $development_mode Whether to allow development resources
     */
    public static function setSecurityHeaders($development_mode = false) {
        
        // Prevent multiple header calls
        if (headers_sent()) {
            return;
        }
        
        // Content Security Policy
        $csp_directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
            "font-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "media-src 'self' data:",
            "connect-src 'self'",
            "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'self'"
        ];
        
        // In development mode, allow additional sources for debugging
        if ($development_mode) {
            $csp_directives[] = "connect-src 'self' https://cdn.jsdelivr.net";
        }
        
        $csp_header = implode('; ', $csp_directives);
        header("Content-Security-Policy: " . $csp_header);
        
        // Additional security headers
        header("X-Frame-Options: DENY");
        header("X-Content-Type-Options: nosniff");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()");
        
        // HTTPS enforcement (uncomment when using HTTPS)
        // header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
    }
    
    /**
     * Set CSP for pages that need CDN access
     */
    public static function setCDNFriendlyCSP() {
        if (headers_sent()) {
            return;
        }
        
        $csp_directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
            "font-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "media-src 'self' data:",
            "connect-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
            "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'self'"
        ];
        
        $csp_header = implode('; ', $csp_directives);
        header("Content-Security-Policy: " . $csp_header);
        
        // Other security headers remain the same
        header("X-Frame-Options: DENY");
        header("X-Content-Type-Options: nosniff");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
    }
    
    /**
     * Disable CSP for development/debugging
     */
    public static function disableCSPForDevelopment() {
        if (headers_sent()) {
            return;
        }
        
        // Very permissive CSP for development only
        header("Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' data: https: http:");
        
        // Warning comment for development
        // This should NEVER be used in production!
    }
    
    /**
     * Check if we're in development mode
     */
    public static function isDevelopmentMode() {
        // Check various indicators for development environment
        $dev_indicators = [
            $_SERVER['HTTP_HOST'] === 'localhost',
            strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false,
            strpos($_SERVER['HTTP_HOST'], '.local') !== false,
            strpos($_SERVER['SERVER_NAME'], 'xampp') !== false
        ];
        
        return in_array(true, $dev_indicators);
    }
}

// Disable CSP temporarily to fix audio issues
// if (SecurityConfig::isDevelopmentMode()) {
//     SecurityConfig::setCDNFriendlyCSP();
// } else {
//     SecurityConfig::setSecurityHeaders();
// }

// Only set basic security headers without CSP
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
?>