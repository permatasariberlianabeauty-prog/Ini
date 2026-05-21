<?php
/**
 * NOXARA - CSRF Protection
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Generate CSRF token
 */
function csrf_generate(): string {
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time']) 
        || (time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_LIFETIME) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get CSRF token
 */
function csrf_token(): string {
    return csrf_generate();
}

/**
 * Generate CSRF input field
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Generate CSRF meta tag
 */
function csrf_meta(): string {
    return '<meta name="csrf-token" content="' . csrf_token() . '">';
}

/**
 * Validate CSRF token
 */
function csrf_validate(?string $token = null): bool {
    $token = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    
    if (empty($token) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    if (!isset($_SESSION['csrf_token_time']) || 
        (time() - $_SESSION['csrf_token_time']) > CSRF_TOKEN_LIFETIME) {
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}


/**
 * Verify CSRF and die if invalid
 */
function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_validate()) {
            http_response_code(403);
            if (is_ajax()) {
                json_response(['success' => false, 'message' => 'Invalid security token. Please refresh the page.'], 403);
            }
            die('Invalid security token. Please refresh the page and try again.');
        }
    }
}

/**
 * Check if request is AJAX
 */
function is_ajax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Regenerate CSRF token
 */
function csrf_regenerate(): string {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
    return $_SESSION['csrf_token'];
}
