<?php
/**
 * NOXARA - Session Configuration
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

// Session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', APP_ENV === 'production' ? 1 : 0);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name('NOXARA_SESSION');
    session_start();
}

// Regenerate session ID periodically
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) { // 30 minutes
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

/**
 * Set session value
 */
function session_set(string $key, mixed $value): void {
    $_SESSION[$key] = $value;
}

/**
 * Get session value
 */
function session_get(string $key, mixed $default = null): mixed {
    return $_SESSION[$key] ?? $default;
}

/**
 * Check if session key exists
 */
function session_has(string $key): bool {
    return isset($_SESSION[$key]);
}

/**
 * Remove session value
 */
function session_remove(string $key): void {
    unset($_SESSION[$key]);
}


/**
 * Clear all session data
 */
function session_clear(): void {
    $_SESSION = [];
}

/**
 * Destroy session completely
 */
function session_destroy_all(): void {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Flash message functions
 */
function flash_set(string $type, string $message): void {
    $_SESSION['flash'][$type] = $message;
}

function flash_get(string $type): ?string {
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

function flash_has(string $type): bool {
    return isset($_SESSION['flash'][$type]);
}

function flash_all(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
