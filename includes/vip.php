<?php
/**
 * NOXARA - VIP Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get all VIP levels
 */
function get_vip_levels(): array {
    $stmt = db()->prepare("SELECT * FROM vip_levels ORDER BY level ASC");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get VIP level info
 */
function get_vip_level(int $level): ?array {
    $stmt = db()->prepare("SELECT * FROM vip_levels WHERE level = ?");
    $stmt->bind_param("i", $level);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Recalculate user VIP level based on total_topup
 */
function recalculate_vip(int $userId): void {
    $stmt = db()->prepare("SELECT total_topup, vip_level FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) return;
    
    $currentLevel = $user['vip_level'];
    $totalTopup = $user['total_topup'];
    
    // Get highest qualified VIP level
    $stmt = db()->prepare("
        SELECT level FROM vip_levels 
        WHERE min_topup <= ? 
        ORDER BY level DESC 
        LIMIT 1
    ");
    $stmt->bind_param("d", $totalTopup);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    $newLevel = $result ? $result['level'] : 0;
    
    // VIP only goes up, never down
    if ($newLevel > $currentLevel) {
        $stmt = db()->prepare("UPDATE users SET vip_level = ? WHERE id = ?");
        $stmt->bind_param("ii", $newLevel, $userId);
        $stmt->execute();
        
        // Notification
        notify_vip_upgrade($userId, $newLevel);
        
        // Activity feed
        add_activity_feed($userId, ACTIVITY_VIP_UPGRADE, $newLevel);
    }
}


/**
 * Get VIP progress to next level
 */
function get_vip_progress(int $userId): array {
    $stmt = db()->prepare("SELECT total_topup, vip_level FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) {
        return ['current' => 0, 'next' => null, 'progress' => 0, 'remaining' => 0];
    }
    
    $currentLevel = $user['vip_level'];
    $totalTopup = $user['total_topup'];
    
    // Get next level
    $stmt = db()->prepare("
        SELECT * FROM vip_levels 
        WHERE level > ? 
        ORDER BY level ASC 
        LIMIT 1
    ");
    $stmt->bind_param("i", $currentLevel);
    $stmt->execute();
    $nextLevel = $stmt->get_result()->fetch_assoc();
    
    if (!$nextLevel) {
        return [
            'current' => $currentLevel,
            'next' => null,
            'progress' => 100,
            'remaining' => 0,
            'is_max' => true
        ];
    }
    
    // Get current level min
    $currentLevelData = get_vip_level($currentLevel);
    $currentMin = $currentLevelData ? $currentLevelData['min_topup'] : 0;
    
    $range = $nextLevel['min_topup'] - $currentMin;
    $progress = $range > 0 ? (($totalTopup - $currentMin) / $range) * 100 : 0;
    $remaining = max(0, $nextLevel['min_topup'] - $totalTopup);
    
    return [
        'current' => $currentLevel,
        'next' => $nextLevel,
        'progress' => min(100, $progress),
        'remaining' => $remaining,
        'is_max' => false
    ];
}

/**
 * Redeem VIP code
 */
function redeem_vip_code(int $userId, string $code): array {
    $stmt = db()->prepare("
        SELECT * FROM vip_codes 
        WHERE code = ? AND is_active = 1 
        AND (expires_at IS NULL OR expires_at > NOW())
        AND (max_uses = 0 OR used_count < max_uses)
    ");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $vipCode = $stmt->get_result()->fetch_assoc();
    
    if (!$vipCode) {
        return ['success' => false, 'message' => 'Kode VIP tidak valid atau sudah kadaluarsa'];
    }
    
    // Check if user already used this code
    $stmt = db()->prepare("SELECT id FROM vip_code_uses WHERE user_id = ? AND vip_code_id = ?");
    $stmt->bind_param("ii", $userId, $vipCode['id']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Anda sudah menggunakan kode ini'];
    }
    
    // Get user current VIP
    $stmt = db()->prepare("SELECT vip_level FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user['vip_level'] >= $vipCode['target_vip_level']) {
        return ['success' => false, 'message' => 'Level VIP Anda sudah sama atau lebih tinggi'];
    }
    
    db()->begin_transaction();
    
    try {
        // Update user VIP
        $stmt = db()->prepare("UPDATE users SET vip_level = ? WHERE id = ?");
        $stmt->bind_param("ii", $vipCode['target_vip_level'], $userId);
        $stmt->execute();
        
        // Record usage
        $stmt = db()->prepare("INSERT INTO vip_code_uses (user_id, vip_code_id, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ii", $userId, $vipCode['id']);
        $stmt->execute();
        
        // Update code used count
        $stmt = db()->prepare("UPDATE vip_codes SET used_count = used_count + 1 WHERE id = ?");
        $stmt->bind_param("i", $vipCode['id']);
        $stmt->execute();
        
        db()->commit();
        
        notify_vip_upgrade($userId, $vipCode['target_vip_level']);
        
        return ['success' => true, 'message' => 'Selamat! VIP Anda naik ke Level ' . $vipCode['target_vip_level']];
        
    } catch (Exception $e) {
        db()->rollback();
        return ['success' => false, 'message' => 'Gagal menggunakan kode VIP'];
    }
}

/**
 * Get withdraw settings for VIP level
 */
function get_withdraw_settings(int $vipLevel): array {
    $level = get_vip_level($vipLevel);
    
    if (!$level) {
        return ['min_withdraw' => 100000, 'fee_percent' => 10];
    }
    
    return [
        'min_withdraw' => $level['min_withdraw'],
        'fee_percent' => $level['withdraw_fee_percent']
    ];
}
