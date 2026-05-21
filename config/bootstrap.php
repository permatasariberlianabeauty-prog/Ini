<?php
/**
 * NOXARA - Bootstrap File
 * Load all configuration and includes
 */

// Define access constant
define('NOXARA_ACCESS', true);

// Error reporting based on environment
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__DIR__) . '/logs/error.log');

// Load configuration files
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';

// Show errors in development
if (APP_DEBUG) {
    ini_set('display_errors', 1);
}

// Load core includes
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/wallet.php';
require_once ROOT_PATH . '/includes/ledger.php';
require_once ROOT_PATH . '/includes/notification.php';

// Set default headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');

if (APP_ENV === 'production') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Initialize database connection
try {
    $db = Database::getInstance();
} catch (Exception $e) {
    if (APP_DEBUG) {
        die("Bootstrap Error: " . $e->getMessage());
    }
    die("System initialization failed. Please try again later.");
}
