<?php
/**
 * NOXARA - Mining Functions (2-Hour Mining System)
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get user's active packages
 */
function get_active_packages(int $userId): array {
    $stmt = db()->prepare("
        SELECT up.*, p.name as product_name, p.price, p.daily_profit, p.category, p.image,
               pc.name as category_name, pc.slug as category_slug
        FROM user_products up
        JOIN products p ON up.product_id = p.id
        JOIN product_categories pc ON p.category_id = pc.id
        WHERE up.user_id = ? AND up.status = 'active'
        ORDER BY up.created_at DESC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get single user product
 */
function get_user_product(int $userProductId, int $userId): ?array {
    $stmt = db()->prepare("
        SELECT up.*, p.name as product_name, p.price, p.daily_profit, p.category
        FROM user_products up
        JOIN products p ON up.product_id = p.id
        WHERE up.id = ? AND up.user_id = ?
    ");
    $stmt->bind_param("ii", $userProductId, $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Check if user can mine today for this package
 */
function can_mine_today(array $package): bool {
    $today = date('Y-m-d');
    return $package['last_mining_date'] !== $today && $package['mining_state'] !== MINING_ACTIVE;
}


/**
 * Start mining for a package
 */
function start_mining(int $userProductId, int $userId): array {
    $package = get_user_product($userProductId, $userId);
    
    if (!$package) {
        return ['success' => false, 'message' => 'Paket tidak ditemukan'];
    }
    
    if ($package['status'] !== 'active') {
        return ['success' => false, 'message' => 'Paket sudah tidak aktif'];
    }
    
    if (!can_mine_today($package)) {
        return ['success' => false, 'message' => 'Anda sudah mining hari ini untuk paket ini'];
    }
    
    $now = date('Y-m-d H:i:s');
    $finishAt = date('Y-m-d H:i:s', strtotime('+' . MINING_DURATION_HOURS . ' hours'));
    $today = date('Y-m-d');
    
    db()->begin_transaction();
    
    try {
        // Update user_product
        $stmt = db()->prepare("
            UPDATE user_products 
            SET mining_state = 'mining', mining_started_at = ?, mining_finished_at = ?, last_mining_date = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("sssii", $now, $finishAt, $today, $userProductId, $userId);
        $stmt->execute();
        
        // Create mining log
        $stmt = db()->prepare("
            INSERT INTO mining_logs (user_id, user_product_id, product_id, profit_amount, status, started_at, mining_date)
            VALUES (?, ?, ?, ?, 'mining', ?, ?)
        ");
        $stmt->bind_param("iiidss", $userId, $userProductId, $package['product_id'], $package['daily_profit'], $now, $today);
        $stmt->execute();
        
        db()->commit();
        
        return [
            'success' => true,
            'message' => 'Mining dimulai!',
            'finish_at' => $finishAt,
            'profit' => $package['daily_profit']
        ];
        
    } catch (Exception $e) {
        db()->rollback();
        log_message("Start mining error: " . $e->getMessage(), 'error');
        return ['success' => false, 'message' => 'Gagal memulai mining'];
    }
}


/**
 * Check if mining is finished
 */
function is_mining_finished(array $package): bool {
    if ($package['mining_state'] !== 'mining') {
        return false;
    }
    
    return strtotime($package['mining_finished_at']) <= time();
}

/**
 * Claim mining profit (manual claim)
 */
function claim_mining_profit(int $userProductId, int $userId): array {
    $package = get_user_product($userProductId, $userId);
    
    if (!$package) {
        return ['success' => false, 'message' => 'Paket tidak ditemukan'];
    }
    
    if ($package['mining_state'] !== 'mining') {
        return ['success' => false, 'message' => 'Tidak ada mining yang sedang berjalan'];
    }
    
    if (!is_mining_finished($package)) {
        $remaining = strtotime($package['mining_finished_at']) - time();
        $hours = floor($remaining / 3600);
        $minutes = floor(($remaining % 3600) / 60);
        return ['success' => false, 'message' => "Mining belum selesai. Sisa: {$hours}j {$minutes}m"];
    }
    
    return finalize_mining($userProductId, $userId, $package);
}

/**
 * Finalize mining and credit profit
 */
function finalize_mining(int $userProductId, int $userId, ?array $package = null): array {
    if (!$package) {
        $package = get_user_product($userProductId, $userId);
    }
    
    if (!$package) {
        return ['success' => false, 'message' => 'Paket tidak ditemukan'];
    }
    
    $profit = $package['daily_profit'];
    $now = date('Y-m-d H:i:s');
    
    db()->begin_transaction();
    
    try {
        // Credit profit to balance
        credit_wallet($userId, $profit, WALLET_BALANCE);
        update_total_earned($userId, $profit);
        
        // Update user_product
        $daysClaimedNew = $package['days_claimed'] + 1;
        $totalProfitNew = $package['total_profit_claimed'] + $profit;
        
        $stmt = db()->prepare("
            UPDATE user_products 
            SET mining_state = 'done', days_claimed = ?, total_profit_claimed = ?
            WHERE id = ?
        ");
        $stmt->bind_param("idi", $daysClaimedNew, $totalProfitNew, $userProductId);
        $stmt->execute();
        
        // Update mining log
        $stmt = db()->prepare("
            UPDATE mining_logs 
            SET status = 'done', finished_at = ?
            WHERE user_product_id = ? AND status = 'mining'
        ");
        $stmt->bind_param("si", $now, $userProductId);
        $stmt->execute();
        
        // Record transaction
        record_transaction($userId, TX_MINING_PROFIT, $profit, WALLET_BALANCE, 
            'Profit mining ' . $package['product_name'], $userProductId, 'user_product');
        
        // Notification
        notify_mining_profit($userId, $profit, $package['product_name']);
        
        // Check if package completed
        if ($daysClaimedNew >= PACKAGE_DURATION_DAYS) {
            complete_package($userProductId, $userId, $package);
        }
        
        db()->commit();
        
        return [
            'success' => true,
            'message' => 'Profit berhasil diklaim!',
            'profit' => $profit,
            'days_claimed' => $daysClaimedNew
        ];
        
    } catch (Exception $e) {
        db()->rollback();
        log_message("Finalize mining error: " . $e->getMessage(), 'error');
        return ['success' => false, 'message' => 'Gagal mengklaim profit'];
    }
}


/**
 * Complete package and return modal
 */
function complete_package(int $userProductId, int $userId, ?array $package = null): void {
    if (!$package) {
        $package = get_user_product($userProductId, $userId);
    }
    
    if (!$package) return;
    
    // Return modal (paid_from_balance)
    $modalReturn = $package['paid_from_balance'];
    
    if ($modalReturn > 0) {
        credit_wallet($userId, $modalReturn, WALLET_BALANCE);
        record_transaction($userId, TX_MODAL_RETURN, $modalReturn, WALLET_BALANCE,
            'Pengembalian modal ' . $package['product_name'], $userProductId, 'user_product');
    }
    
    // Mark package as completed
    $stmt = db()->prepare("UPDATE user_products SET status = 'completed', completed_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $userProductId);
    $stmt->execute();
    
    // Notification
    create_notification(
        $userId,
        'Paket Selesai',
        'Paket ' . $package['product_name'] . ' telah selesai. Modal ' . format_rupiah($modalReturn) . ' dikembalikan.',
        NOTIF_SUCCESS,
        '/pages/my_packages.php'
    );
}

/**
 * Get mining history
 */
function get_mining_history(int $userId, int $limit = 30, int $offset = 0): array {
    $stmt = db()->prepare("
        SELECT ml.*, p.name as product_name, up.days_claimed, up.status as package_status
        FROM mining_logs ml
        JOIN user_products up ON ml.user_product_id = up.id
        JOIN products p ON ml.product_id = p.id
        WHERE ml.user_id = ?
        ORDER BY ml.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("iii", $userId, $limit, $offset);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get mining stats
 */
function get_mining_stats(int $userId): array {
    $stmt = db()->prepare("
        SELECT 
            COUNT(*) as total_mining,
            SUM(CASE WHEN status = 'done' THEN profit_amount ELSE 0 END) as total_profit,
            SUM(CASE WHEN status = 'missed' THEN 1 ELSE 0 END) as missed_count
        FROM mining_logs
        WHERE user_id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get packages currently mining
 */
function get_mining_in_progress(int $userId): array {
    $stmt = db()->prepare("
        SELECT up.*, p.name as product_name, p.daily_profit
        FROM user_products up
        JOIN products p ON up.product_id = p.id
        WHERE up.user_id = ? AND up.mining_state = 'mining'
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
