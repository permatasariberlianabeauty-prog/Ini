<?php
/**
 * NOXARA - General Helper Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Sanitize input
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Escape for output
 */
function e(string $string): string {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency IDR
 */
function format_rupiah(float|int $amount, bool $withSymbol = true): string {
    $formatted = number_format($amount, 0, ',', '.');
    return $withSymbol ? 'Rp ' . $formatted : $formatted;
}

/**
 * Parse rupiah string to number
 */
function parse_rupiah(string $value): float {
    $value = preg_replace('/[^0-9]/', '', $value);
    return (float) $value;
}

/**
 * Format date to Indonesian
 */
function format_date(string $date, string $format = 'd M Y'): string {
    $months = [
        'Jan' => 'Jan', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Apr',
        'May' => 'Mei', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Agu',
        'Sep' => 'Sep', 'Oct' => 'Okt', 'Nov' => 'Nov', 'Dec' => 'Des'
    ];
    
    $formatted = date($format, strtotime($date));
    return strtr($formatted, $months);
}

/**
 * Format datetime to Indonesian
 */
function format_datetime(string $datetime): string {
    return format_date($datetime, 'd M Y H:i');
}


/**
 * Get relative time (time ago)
 */
function time_ago(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    if ($diff < 2592000) return floor($diff / 604800) . ' minggu lalu';
    
    return format_date($datetime);
}

/**
 * Generate random string
 */
function random_string(int $length = 16, bool $uppercase = false): string {
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $str = '';
    for ($i = 0; $i < $length; $i++) {
        $str .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $uppercase ? strtoupper($str) : $str;
}

/**
 * Generate referral code
 */
function generate_referral_code(): string {
    return 'REF-' . strtoupper(random_string(8, true));
}

/**
 * Mask sensitive data
 */
function mask_string(string $str, int $showFirst = 1, int $showLast = 1): string {
    $length = strlen($str);
    if ($length <= $showFirst + $showLast) {
        return str_repeat('*', $length);
    }
    
    $first = substr($str, 0, $showFirst);
    $last = substr($str, -$showLast);
    $middle = str_repeat('*', $length - $showFirst - $showLast);
    
    return $first . $middle . $last;
}

/**
 * Mask username for display
 */
function mask_username(string $username): string {
    return mask_string($username, 1, 1);
}


/**
 * Get greeting based on time
 */
function get_greeting(): string {
    $hour = (int) date('H');
    
    if ($hour >= 5 && $hour < 11) return 'Selamat Pagi';
    if ($hour >= 11 && $hour < 15) return 'Selamat Siang';
    if ($hour >= 15 && $hour < 18) return 'Selamat Sore';
    return 'Selamat Malam';
}

/**
 * JSON response helper
 */
function json_response(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Redirect helper
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Check if string starts with
 */
function starts_with(string $haystack, string $needle): bool {
    return str_starts_with($haystack, $needle);
}

/**
 * Check if string ends with
 */
function ends_with(string $haystack, string $needle): bool {
    return str_ends_with($haystack, $needle);
}

/**
 * Get client IP address
 */
function get_client_ip(): string {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = $_SERVER[$header];
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return '0.0.0.0';
}


/**
 * Get user agent
 */
function get_user_agent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
}

/**
 * Log to file
 */
function log_message(string $message, string $level = 'info', string $file = 'app.log'): void {
    $logPath = LOGS_PATH . '/' . $file;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    
    file_put_contents($logPath, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * Validate email
 */
function is_valid_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Indonesia)
 */
function is_valid_phone(string $phone): bool {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return preg_match('/^(08|628)[0-9]{8,12}$/', $phone);
}

/**
 * Format phone number
 */
function format_phone(string $phone): string {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (str_starts_with($phone, '62')) {
        $phone = '0' . substr($phone, 2);
    }
    return $phone;
}

/**
 * Generate UUID v4
 */
function uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Get setting from database
 */
function get_setting(string $key, mixed $default = null): mixed {
    static $cache = [];
    
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    
    $stmt = db()->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $cache[$key] = $row['setting_value'];
        return $cache[$key];
    }
    
    return $default;
}


/**
 * Update setting in database
 */
function set_setting(string $key, string $value): bool {
    $stmt = db()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                          ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->bind_param("ss", $key, $value);
    return $stmt->execute();
}

/**
 * Get SVG icon from sprite
 */
function icon(string $name, string $class = '', int $size = 24): string {
    $class = $class ? ' class="' . e($class) . '"' : '';
    return '<svg width="' . $size . '" height="' . $size . '"' . $class . '>
        <use href="' . ASSETS_URL . '/img/icons/icons.svg#' . e($name) . '"></use>
    </svg>';
}

/**
 * Check if user is on mobile
 */
function is_mobile(): bool {
    $agent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    $mobileKeywords = ['mobile', 'android', 'iphone', 'ipod', 'blackberry', 'windows phone'];
    
    foreach ($mobileKeywords as $keyword) {
        if (strpos($agent, $keyword) !== false) {
            return true;
        }
    }
    
    return false;
}

/**
 * Asset URL helper
 */
function asset(string $path): string {
    return ASSETS_URL . '/' . ltrim($path, '/');
}

/**
 * URL helper
 */
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Check if current page matches
 */
function is_current_page(string $page): bool {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $page;
}

/**
 * Active class helper for navigation
 */
function nav_active(string $page): string {
    return is_current_page($page) ? 'active' : '';
}
