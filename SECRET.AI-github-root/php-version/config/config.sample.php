<?php
/**
 * SECRET.AI - Application Configuration
 *
 * Update the database credentials below with your GoDaddy cPanel MySQL details
 * (cPanel -> MySQL Databases -> Current Databases / Users).
 */

// Environment: set to 'production' on live hosting, 'development' for local debugging
if (!defined('APP_ENV')) {
    define('APP_ENV', 'production');
}

// Database credentials
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'secret_ai');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

// Email settings (used for Forgot Password recovery emails via PHP mail())
if (!defined('MAIL_FROM')) {
    define('MAIL_FROM', 'noreply@secretai.studio');
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', 'SECRET.AI');
}

// Security & upload limits
if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', 'SECRETAI_SESS');
}
if (!defined('SESSION_IDLE_TIMEOUT')) {
    define('SESSION_IDLE_TIMEOUT', 7200); // 2 hours
}
if (!defined('MAX_PROJECT_IMAGE_BYTES')) {
    define('MAX_PROJECT_IMAGE_BYTES', 10 * 1024 * 1024); // 10 MB
}
if (!defined('MAX_LOGO_BYTES')) {
    define('MAX_LOGO_BYTES', 4 * 1024 * 1024); // 4 MB
}
if (!defined('LOGIN_MAX_ATTEMPTS')) {
    define('LOGIN_MAX_ATTEMPTS', 5);
}
if (!defined('LOGIN_LOCKOUT_MINUTES')) {
    define('LOGIN_LOCKOUT_MINUTES', 15);
}
if (!defined('RESET_TOKEN_MINUTES')) {
    define('RESET_TOKEN_MINUTES', 30);
}
if (!defined('APP_BASE_URL')) {
    // Leave empty ('') for automatic domain/subfolder detection,
    // or set explicitly, e.g. 'https://yourdomain.com' or 'https://yourdomain.com/secret-ai'
    define('APP_BASE_URL', '');
}
