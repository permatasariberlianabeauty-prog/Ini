<?php
/**
 * NOXARA - Referral Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get user's downlines by level
 */
function get_downlines(int $userId, int $level = 1): array {
    $stmt = db()->prepare("
        SELECT u.id, u.username, u.avatar, u.created_at, u.total_topup,
               (SELECT COUNT(*) FROM user_products WHERE user_id = u.id) as has_purchase
        FROM referrals r
        JOIN users u ON r.user_id = u.id
        WHERE r.referrer_id = ? AND r.level = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->bind_param("ii", $userId, $level);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get downline counts per level
 */
function get_downline_counts(int $userId): array {
    $counts = ['L1' => 0, 'L2' => 0, 'L3' => 0, 'total' => 0];
    
    for ($level = 1; $level <= 3; $level++) {
        $stmt = db()->prepare("SELECT COUNT(*) as cnt FROM referrals WHERE referrer_id = ? AND level = ?");
        $stmt->bind_param("ii", $userId, $level);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['cnt'];
        $counts['L' . $level] = $count;
        $counts['total'] += $count;
    }
    
    return $counts;
}

/**
 * Get total referral earnings
 */
function get_referral_earnings(int $userId): float {
    $stmt = db()->prepare("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM commissions 
        WHERE referrer_id = ? AND status = 'paid'
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return (float) $stmt->get_result()->fetch_assoc()['total'];
}


/**
 * Distribute referral commissions on purchase
 */
function distribute_referral_commissions(int $userId, float $purchaseAmount, int $userProductId): void {
    $rates = [
        1 => REFERRAL_L1_RATE,
        2 => REFERRAL_L2_RATE,
        3 => REFERRAL_L3_RATE
    ];
    
    // Get referrers
    $stmt = db()->prepare("SELECT referrer_id, level FROM referrals WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $referrals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    foreach ($referrals as $ref) {
        $level = $ref['level'];
        $referrerId = $ref['referrer_id'];
        
        if (!isset($rates[$level])) continue;
        
        $commission = $purchaseAmount * ($rates[$level] / 100);
        
        if ($commission <= 0) continue;
        
        // Credit commission to referrer's balance
        credit_wallet($referrerId, $commission, WALLET_BALANCE);
        
        // Record commission
        $stmt = db()->prepare("
            INSERT INTO commissions (user_id, referrer_id, level, purchase_amount, rate, amount, user_product_id, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', NOW())
        ");
        $stmt->bind_param("iiidddi", $userId, $referrerId, $level, $purchaseAmount, $rates[$level], $commission, $userProductId);
        $stmt->execute();
        
        // Record transaction
        record_transaction($referrerId, TX_REFERRAL_COMMISSION, $commission, WALLET_BALANCE,
            'Komisi referral L' . $level, $userId, 'user');
        
        // Get buyer username for notification
        $stmt = db()->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $buyer = $stmt->get_result()->fetch_assoc();
        
        // Notification
        notify_referral_commission($referrerId, $commission, mask_username($buyer['username']));
    }
}

/**
 * Get commission history
 */
function get_commission_history(int $userId, int $limit = 20): array {
    $stmt = db()->prepare("
        SELECT c.*, u.username as buyer_username
        FROM commissions c
        JOIN users u ON c.user_id = u.id
        WHERE c.referrer_id = ?
        ORDER BY c.created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Check if downline is active (has made purchase or topup)
 */
function is_downline_active(int $userId): bool {
    $stmt = db()->prepare("
        SELECT 1 FROM users u
        WHERE u.id = ? AND (u.total_topup > 0 OR EXISTS (SELECT 1 FROM user_products WHERE user_id = u.id))
        LIMIT 1
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->num_rows > 0;
}

/**
 * Get referral link
 */
function get_referral_link(string $referralCode): string {
    return BASE_URL . '/auth/register.php?ref=' . $referralCode;
}

/**
 * Get active downline count
 */
function get_active_downline_count(int $userId): int {
    $stmt = db()->prepare("
        SELECT COUNT(*) as cnt
        FROM referrals r
        JOIN users u ON r.user_id = u.id
        WHERE r.referrer_id = ? AND (u.total_topup > 0 OR EXISTS (SELECT 1 FROM user_products WHERE user_id = u.id))
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc()['cnt'];
}
