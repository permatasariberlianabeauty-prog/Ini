<?php
/**
 * NOXARA - Leaderboard Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get top miners (by profit)
 */
function get_top_miners(string $period = 'daily', int $limit = 10): array {
    $dateCondition = match($period) {
        'daily' => "DATE(ml.created_at) = CURDATE()",
        'weekly' => "ml.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
        'monthly' => "ml.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        default => "1=1"
    };
    
    $stmt = db()->prepare("
        SELECT u.id, u.username, u.avatar, u.vip_level, 
               SUM(ml.profit_amount) as total_profit,
               COUNT(ml.id) as mining_count
        FROM mining_logs ml
        JOIN users u ON ml.user_id = u.id
        WHERE ml.status = 'done' AND {$dateCondition}
        GROUP BY u.id
        ORDER BY total_profit DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get top referrers (by commission)
 */
function get_top_referrers(string $period = 'weekly', int $limit = 10): array {
    $dateCondition = match($period) {
        'weekly' => "c.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
        'monthly' => "c.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        default => "1=1"
    };
    
    $stmt = db()->prepare("
        SELECT u.id, u.username, u.avatar, u.vip_level,
               SUM(c.amount) as total_commission,
               COUNT(DISTINCT c.user_id) as referral_count
        FROM commissions c
        JOIN users u ON c.referrer_id = u.id
        WHERE c.status = 'paid' AND {$dateCondition}
        GROUP BY u.id
        ORDER BY total_commission DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get top earners (all time)
 */
function get_top_earners(int $limit = 10): array {
    $stmt = db()->prepare("
        SELECT u.id, u.username, u.avatar, u.vip_level, w.total_earned
        FROM users u
        JOIN user_wallets w ON u.id = w.user_id
        WHERE u.is_active = 1
        ORDER BY w.total_earned DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get user rank
 */
function get_user_rank(int $userId, string $type = 'miners', string $period = 'daily'): ?int {
    // This is a simplified version - in production, use cached leaderboard
    $leaderboard = match($type) {
        'miners' => get_top_miners($period, 1000),
        'referrers' => get_top_referrers($period, 1000),
        default => get_top_earners(1000)
    };
    
    foreach ($leaderboard as $index => $user) {
        if ($user['id'] === $userId) {
            return $index + 1;
        }
    }
    
    return null;
}
