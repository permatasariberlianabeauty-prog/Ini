<?php
/**
 * NOXARA - Achievement Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get all achievements
 */
function get_achievements(): array {
    $stmt = db()->prepare("SELECT * FROM achievements WHERE is_active = 1 ORDER BY sort_order ASC");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get user achievements
 */
function get_user_achievements(int $userId): array {
    $stmt = db()->prepare("
        SELECT a.*, ua.unlocked_at, ua.claimed_at,
               CASE WHEN ua.id IS NOT NULL THEN 1 ELSE 0 END as unlocked
        FROM achievements a
        LEFT JOIN user_achievements ua ON a.id = ua.achievement_id AND ua.user_id = ?
        WHERE a.is_active = 1
        ORDER BY a.sort_order ASC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Check and unlock achievements
 */
function check_achievements(int $userId): array {
    $unlocked = [];
    
    // Get user stats
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    $wallet = get_wallet($userId);
    $miningStats = get_mining_stats($userId);
    $downlineCounts = get_downline_counts($userId);
    
    // Achievement checks
    $checks = [
        'first_login' => true,
        'first_purchase' => check_first_purchase($userId),
        'first_mining' => ($miningStats['total_mining'] ?? 0) >= 1,
        'streak_7' => $user['current_streak'] >= 7,
        'streak_30' => $user['current_streak'] >= 30,
        'mining_30' => ($miningStats['total_mining'] ?? 0) >= 30,
        'mining_streak_7' => $user['mining_streak'] >= 7,
        'first_topup' => $user['total_topup'] > 0,
        'refer_1' => get_active_downline_count($userId) >= 1,
        'refer_10' => $downlineCounts['total'] >= 10,
        'vip_1' => $user['vip_level'] >= 1,
        'vip_2' => $user['vip_level'] >= 2,
        'vip_3' => $user['vip_level'] >= 3,
    ];
    
    foreach ($checks as $slug => $achieved) {
        if ($achieved) {
            $result = unlock_achievement($userId, $slug);
            if ($result) {
                $unlocked[] = $result;
            }
        }
    }
    
    return $unlocked;
}


/**
 * Unlock achievement
 */
function unlock_achievement(int $userId, string $slug): ?array {
    // Get achievement
    $stmt = db()->prepare("SELECT * FROM achievements WHERE slug = ? AND is_active = 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $achievement = $stmt->get_result()->fetch_assoc();
    
    if (!$achievement) return null;
    
    // Check if already unlocked
    $stmt = db()->prepare("SELECT id FROM user_achievements WHERE user_id = ? AND achievement_id = ?");
    $stmt->bind_param("ii", $userId, $achievement['id']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return null;
    }
    
    // Unlock
    $stmt = db()->prepare("INSERT INTO user_achievements (user_id, achievement_id, unlocked_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("ii", $userId, $achievement['id']);
    $stmt->execute();
    
    // Notification
    create_notification($userId, 'Achievement Unlocked!', 
        'Anda membuka achievement: ' . $achievement['name'],
        NOTIF_SUCCESS, '/pages/profile.php#achievements');
    
    return $achievement;
}

/**
 * Claim achievement reward
 */
function claim_achievement_reward(int $userId, int $achievementId): array {
    $stmt = db()->prepare("
        SELECT ua.*, a.reward_amount, a.name 
        FROM user_achievements ua
        JOIN achievements a ON ua.achievement_id = a.id
        WHERE ua.user_id = ? AND ua.achievement_id = ? AND ua.claimed_at IS NULL
    ");
    $stmt->bind_param("ii", $userId, $achievementId);
    $stmt->execute();
    $userAchievement = $stmt->get_result()->fetch_assoc();
    
    if (!$userAchievement) {
        return ['success' => false, 'message' => 'Achievement tidak ditemukan atau sudah diklaim'];
    }
    
    $reward = $userAchievement['reward_amount'];
    
    // Credit reward
    credit_wallet($userId, $reward, WALLET_BALANCE);
    
    // Mark claimed
    $stmt = db()->prepare("UPDATE user_achievements SET claimed_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $userAchievement['id']);
    $stmt->execute();
    
    // Transaction
    record_transaction($userId, TX_BONUS_DAILY, $reward, WALLET_BALANCE, 
        'Hadiah achievement: ' . $userAchievement['name']);
    
    return [
        'success' => true,
        'reward' => $reward,
        'message' => 'Hadiah ' . format_rupiah($reward) . ' berhasil diklaim!'
    ];
}

/**
 * Check first purchase
 */
function check_first_purchase(int $userId): bool {
    $stmt = db()->prepare("SELECT id FROM user_products WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

/**
 * Get achievement progress
 */
function get_achievement_progress(int $userId): array {
    $achievements = get_user_achievements($userId);
    $total = count($achievements);
    $unlocked = count(array_filter($achievements, fn($a) => $a['unlocked']));
    $claimed = count(array_filter($achievements, fn($a) => $a['claimed_at']));
    
    return [
        'total' => $total,
        'unlocked' => $unlocked,
        'claimed' => $claimed,
        'progress' => $total > 0 ? ($unlocked / $total) * 100 : 0
    ];
}
