<?php
/**
 * SECRET.AI - Application Bootstrap
 */

if (!defined('SECRETAI_ROOT')) {
    define('SECRETAI_ROOT', dirname(__DIR__));
}

$configFile = SECRETAI_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    $configFile = SECRETAI_ROOT . '/config/config.sample.php';
}
require_once $configFile;

// Error visibility based on environment
if (defined('APP_ENV') && APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Default timezone
if (!ini_get('date.timezone')) {
    date_default_timezone_set('UTC');
}

// Security headers (fallback when Apache mod_headers isn't available)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once SECRETAI_ROOT . '/includes/helpers.php';
require_once SECRETAI_ROOT . '/includes/db.php';
require_once SECRETAI_ROOT . '/includes/csrf.php';
require_once SECRETAI_ROOT . '/includes/auth.php';
require_once SECRETAI_ROOT . '/includes/upload.php';
require_once SECRETAI_ROOT . '/includes/settings.php';
require_once SECRETAI_ROOT . '/includes/projects.php';
