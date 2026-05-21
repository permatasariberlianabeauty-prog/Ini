<?php
/**
 * NOXARA - Authentication Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Check if user is logged in
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

/**
 * Get current user ID
 */
function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function current_user(): ?array {
    static $user = null;
    
    if ($user !== null) {
        return $user;
    }
    
    if (!is_logged_in()) {
        return null;
    }
    
    $stmt = db()->prepare("
        SELECT u.*, w.balance, w.bonus_balance, w.hold_balance, w.total_earned, w.total_withdrawn
        FROM users u
        LEFT JOIN user_wallets w ON u.id = w.user_id
        WHERE u.id = ? AND u.is_active = 1 AND u.is_blocked = 0
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $user = $result->fetch_assoc();
    return $user;
}

/**
 * Require user to be logged in
 */
function require_login(): void {
    if (!is_logged_in()) {
        if (is_ajax()) {
            json_response(['success' => false, 'message' => 'Silakan login terlebih dahulu'], 401);
        }
        flash_set('error', 'Silakan login terlebih dahulu');
        redirect(url('auth/login.php'));
    }
}


/**
 * Attempt user login
 */
function attempt_login(string $username, string $password): array {
    $username = trim($username);
    
    // Check login attempts
    $stmt = db()->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        return ['success' => false, 'message' => 'Username atau password salah'];
    }
    
    // Check if locked
    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
        $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
        return ['success' => false, 'message' => "Akun terkunci. Coba lagi dalam {$remaining} menit"];
    }
    
    // Check if blocked
    if ($user['is_blocked']) {
        return ['success' => false, 'message' => 'Akun Anda telah diblokir. Hubungi admin.'];
    }
    
    // Check if inactive
    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Akun belum aktif. Silakan verifikasi email.'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        // Increment login attempts
        $attempts = $user['login_attempts'] + 1;
        $lockedUntil = null;
        
        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME);
            $attempts = 0;
        }
        
        $stmt = db()->prepare("UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?");
        $stmt->bind_param("isi", $attempts, $lockedUntil, $user['id']);
        $stmt->execute();
        
        // Log failed attempt
        log_login_attempt($user['id'], 'failed', 'Invalid password');
        
        $remaining = LOGIN_MAX_ATTEMPTS - $attempts;
        if ($remaining > 0) {
            return ['success' => false, 'message' => "Password salah. {$remaining} percobaan tersisa"];
        }
        return ['success' => false, 'message' => 'Terlalu banyak percobaan. Akun dikunci 30 menit'];
    }
    
    // Success - reset attempts and update last login
    $stmt = db()->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    session_regenerate_id(true);
    
    // Log success
    log_login_attempt($user['id'], 'success');
    
    return ['success' => true, 'message' => 'Login berhasil', 'user' => $user];
}


/**
 * Register new user
 */
function register_user(array $data): array {
    $username = trim($data['username']);
    $email = trim($data['email']);
    $phone = format_phone($data['phone'] ?? '');
    $password = $data['password'];
    $referralCode = trim($data['referral_code'] ?? '');
    
    // Validation
    if (strlen($username) < 4 || strlen($username) > 20) {
        return ['success' => false, 'message' => 'Username harus 4-20 karakter'];
    }
    
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['success' => false, 'message' => 'Username hanya boleh huruf, angka, dan underscore'];
    }
    
    if (!is_valid_email($email)) {
        return ['success' => false, 'message' => 'Format email tidak valid'];
    }
    
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password minimal 6 karakter'];
    }
    
    // Check existing
    $stmt = db()->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Username atau email sudah terdaftar'];
    }
    
    // Check referral
    $referredBy = null;
    if ($referralCode) {
        $stmt = db()->prepare("SELECT id FROM users WHERE referral_code = ? AND is_active = 1");
        $stmt->bind_param("s", $referralCode);
        $stmt->execute();
        $ref = $stmt->get_result()->fetch_assoc();
        if ($ref) {
            $referredBy = $ref['id'];
        }
    }
    
    // Generate referral code for new user
    $newReferralCode = generate_referral_code();
    while (true) {
        $stmt = db()->prepare("SELECT id FROM users WHERE referral_code = ?");
        $stmt->bind_param("s", $newReferralCode);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) break;
        $newReferralCode = generate_referral_code();
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    
    db()->begin_transaction();
    
    try {
        // Insert user
        $stmt = db()->prepare("
            INSERT INTO users (username, email, phone, password, referral_code, referred_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("sssssi", $username, $email, $phone, $hashedPassword, $newReferralCode, $referredBy);
        $stmt->execute();
        $userId = db()->insert_id;
        
        // Create wallet with registration bonus
        $stmt = db()->prepare("INSERT INTO user_wallets (user_id, bonus_balance) VALUES (?, ?)");
        $bonus = REGISTRATION_BONUS;
        $stmt->bind_param("id", $userId, $bonus);
        $stmt->execute();
        
        // Record bonus transaction
        record_transaction($userId, TX_BONUS_REGISTRATION, $bonus, WALLET_BONUS, 'Bonus pendaftaran');
        
        // Create referral relationship
        if ($referredBy) {
            create_referral_chain($userId, $referredBy);
        }
        
        db()->commit();
        
        return ['success' => true, 'message' => 'Registrasi berhasil! Silakan login.', 'user_id' => $userId];
        
    } catch (Exception $e) {
        db()->rollback();
        log_message("Registration error: " . $e->getMessage(), 'error');
        return ['success' => false, 'message' => 'Terjadi kesalahan. Silakan coba lagi.'];
    }
}


/**
 * Logout user
 */
function logout(): void {
    session_destroy_all();
}

/**
 * Log login attempt
 */
function log_login_attempt(int $userId, string $status, string $reason = null): void {
    $ip = get_client_ip();
    $userAgent = get_user_agent();
    
    $stmt = db()->prepare("
        INSERT INTO user_login_logs (user_id, ip_address, user_agent, status, reason, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("issss", $userId, $ip, $userAgent, $status, $reason);
    $stmt->execute();
}

/**
 * Verify user PIN
 */
function verify_pin(int $userId, string $pin): bool {
    $stmt = db()->prepare("SELECT pin FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user || !$user['pin']) {
        return false;
    }
    
    return password_verify($pin, $user['pin']);
}

/**
 * Set user PIN
 */
function set_user_pin(int $userId, string $pin): bool {
    $hashedPin = password_hash($pin, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    
    $stmt = db()->prepare("UPDATE users SET pin = ? WHERE id = ?");
    $stmt->bind_param("si", $hashedPin, $userId);
    return $stmt->execute();
}

/**
 * Check if user has PIN set
 */
function has_pin(int $userId): bool {
    $stmt = db()->prepare("SELECT pin FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    return !empty($user['pin']);
}

/**
 * Create referral chain (L1, L2, L3)
 */
function create_referral_chain(int $userId, int $referrerId): void {
    // L1 - Direct referrer
    $stmt = db()->prepare("INSERT INTO referrals (user_id, referrer_id, level) VALUES (?, ?, 1)");
    $stmt->bind_param("ii", $userId, $referrerId);
    $stmt->execute();
    
    // L2 - Referrer's referrer
    $stmt = db()->prepare("SELECT referred_by FROM users WHERE id = ?");
    $stmt->bind_param("i", $referrerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $l1 = $result->fetch_assoc();
    
    if ($l1 && $l1['referred_by']) {
        $stmt = db()->prepare("INSERT INTO referrals (user_id, referrer_id, level) VALUES (?, ?, 2)");
        $stmt->bind_param("ii", $userId, $l1['referred_by']);
        $stmt->execute();
        
        // L3
        $stmt = db()->prepare("SELECT referred_by FROM users WHERE id = ?");
        $stmt->bind_param("i", $l1['referred_by']);
        $stmt->execute();
        $result = $stmt->get_result();
        $l2 = $result->fetch_assoc();
        
        if ($l2 && $l2['referred_by']) {
            $stmt = db()->prepare("INSERT INTO referrals (user_id, referrer_id, level) VALUES (?, ?, 3)");
            $stmt->bind_param("ii", $userId, $l2['referred_by']);
            $stmt->execute();
        }
    }
}
