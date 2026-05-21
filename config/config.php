<?php
/**
 * NOXARA - Main Configuration
 * Digital Mining Investment Platform
 */

// Prevent direct access
if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

// Environment
define('APP_ENV', 'production'); // development | production
define('APP_DEBUG', false);
define('APP_NAME', 'NOXARA');
define('APP_TAGLINE', 'Invest Smarter, Grow Faster');
define('APP_VERSION', '2.0.0');

// Base URL - Change this for production
define('BASE_URL', 'https://noxara.page');
define('ASSETS_URL', BASE_URL . '/assets');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'noxara_oke12');
define('DB_USER', 'noxara_Oke12');
define('DB_PASS', 'GANTI_PASSWORD_DATABASE'); // WAJIB GANTI!
define('DB_CHARSET', 'utf8mb4');

// Security
define('SETUP_TOKEN', 'NOXARA_SETUP_GANTI_TOKEN_INI'); // WAJIB GANTI!
define('HASH_COST', 10);
define('SESSION_LIFETIME', 86400); // 24 hours
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 1800); // 30 minutes

// Timezone
date_default_timezone_set('Asia/Jakarta');
define('APP_TIMEZONE', 'Asia/Jakarta');

// Cashify QRIS Configuration
define('CASHIFY_API_KEY', 'cashify_261885e5c5f830e68f929de05e3bfdf72e118d859edc5419472f79a813eed3ea');
define('CASHIFY_QRIS_ID', '1b935c41-bf43-4075-8f57-56b6cbfa2d07');
define('CASHIFY_BASE_URL', 'https://cashify.my.id/api/generate');
define('CASHIFY_PACKAGE_IDS', '["com.orderkuota.app"]');
define('QRIS_EXPIRE_MINUTES', 15);


// QR Generator
define('QR_GENERATOR_URL', 'https://larabert-qrgen.hf.space/v1/create-qr-code');
define('QR_STYLE', 2);
define('QR_COLOR', '00D4FF');

// Upload Configuration
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_IMAGE_EXTS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('LOGS_PATH', ROOT_PATH . '/logs');
define('BACKUPS_PATH', ROOT_PATH . '/backups');

// Mining Configuration
define('MINING_DURATION_HOURS', 2);
define('MINING_RESET_HOUR', 0); // 00:01 WIB
define('PACKAGE_DURATION_DAYS', 30);

// Referral Commission Rates
define('REFERRAL_L1_RATE', 3.00);    // 3%
define('REFERRAL_L2_RATE', 1.50);    // 1.5%
define('REFERRAL_L3_RATE', 0.75);    // 0.75%

// Topup Limits
define('TOPUP_MIN', 10000);
define('TOPUP_MAX', 50000000);

// Registration Bonus
define('REGISTRATION_BONUS', 10000); // Rp 10.000 ke bonus_balance

// Currency
define('CURRENCY_CODE', 'IDR');
define('CURRENCY_SYMBOL', 'Rp');
