<?php
/**
 * NOXARA - Topup Functions (Cashify QRIS Integration)
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Generate QRIS via Cashify
 */
function generate_qris(int $amount): array {
    $url = CASHIFY_BASE_URL . '/qris';
    
    $data = [
        'id' => CASHIFY_QRIS_ID,
        'amount' => $amount,
        'useUniqueCode' => true,
        'packageIds' => json_decode(CASHIFY_PACKAGE_IDS),
        'expiredInMinutes' => QRIS_EXPIRE_MINUTES
    ];
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-license-key: ' . CASHIFY_API_KEY
        ],
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        log_message("Cashify QRIS error: " . $error, 'error', 'topup.log');
        return ['success' => false, 'message' => 'Gagal menghubungi payment gateway'];
    }
    
    $result = json_decode($response, true);
    
    if ($httpCode !== 200 || !isset($result['data'])) {
        log_message("Cashify QRIS failed: " . $response, 'error', 'topup.log');
        return ['success' => false, 'message' => 'Gagal membuat QRIS'];
    }
    
    return [
        'success' => true,
        'data' => $result['data']
    ];
}


/**
 * Check QRIS payment status
 */
function check_qris_status(string $transactionId): array {
    $url = CASHIFY_BASE_URL . '/check-status';
    
    $data = ['transactionId' => $transactionId];
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-license-key: ' . CASHIFY_API_KEY
        ],
        CURLOPT_TIMEOUT => 15
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if ($httpCode !== 200 || !isset($result['data'])) {
        return ['success' => false, 'status' => 'error'];
    }
    
    return [
        'success' => true,
        'status' => $result['data']['status'],
        'data' => $result['data']
    ];
}

/**
 * Cancel QRIS transaction
 */
function cancel_qris(string $transactionId): bool {
    $url = CASHIFY_BASE_URL . '/cancel-status';
    
    $data = ['transactionId' => $transactionId];
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-license-key: ' . CASHIFY_API_KEY
        ],
        CURLOPT_TIMEOUT => 15
    ]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return isset($result['status']) && $result['status'] === 200;
}


/**
 * Create topup record
 */
function create_topup(int $userId, int $amount, array $qrisData, ?string $voucherCode = null): int {
    $transactionId = $qrisData['transactionId'];
    $qrString = $qrisData['qr_string'];
    $totalAmount = $qrisData['totalAmount'];
    $uniqueNominal = $qrisData['uniqueNominal'] ?? 0;
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . QRIS_EXPIRE_MINUTES . ' minutes'));
    
    $stmt = db()->prepare("
        INSERT INTO topups (user_id, amount, total_amount, unique_nominal, transaction_id, qr_string, voucher_code, expires_at, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param("iiidssss", $userId, $amount, $totalAmount, $uniqueNominal, $transactionId, $qrString, $voucherCode, $expiresAt);
    $stmt->execute();
    
    return db()->insert_id;
}

/**
 * Get topup by ID
 */
function get_topup(int $topupId): ?array {
    $stmt = db()->prepare("SELECT * FROM topups WHERE id = ?");
    $stmt->bind_param("i", $topupId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get topup by transaction ID
 */
function get_topup_by_transaction(string $transactionId): ?array {
    $stmt = db()->prepare("SELECT * FROM topups WHERE transaction_id = ?");
    $stmt->bind_param("s", $transactionId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Process successful topup
 */
function process_topup_success(int $topupId): array {
    $topup = get_topup($topupId);
    
    if (!$topup) {
        return ['success' => false, 'message' => 'Topup tidak ditemukan'];
    }
    
    if ($topup['status'] !== 'pending') {
        return ['success' => false, 'message' => 'Topup sudah diproses'];
    }
    
    db()->begin_transaction();
    
    try {
        $amount = $topup['total_amount'];
        $userId = $topup['user_id'];
        
        // Credit to balance
        credit_wallet($userId, $amount, WALLET_BALANCE);
        
        // Update topup status
        $stmt = db()->prepare("UPDATE topups SET status = 'paid', paid_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $topupId);
        $stmt->execute();
        
        // Record transaction
        record_transaction($userId, TX_TOPUP, $amount, WALLET_BALANCE, 'Top up via QRIS', $topupId, 'topup');
        
        // Update user total_topup
        $stmt = db()->prepare("UPDATE users SET total_topup = total_topup + ? WHERE id = ?");
        $stmt->bind_param("di", $amount, $userId);
        $stmt->execute();
        
        // Process voucher bonus if any
        if ($topup['voucher_code']) {
            process_topup_voucher_bonus($userId, $topup['voucher_code'], $amount);
        }
        
        // Check VIP upgrade
        recalculate_vip($userId);
        
        // Notification
        notify_topup_success($userId, $amount);
        
        // Activity feed
        add_activity_feed($userId, ACTIVITY_TOPUP, $amount);
        
        db()->commit();
        
        return ['success' => true, 'message' => 'Top up berhasil!', 'amount' => $amount];
        
    } catch (Exception $e) {
        db()->rollback();
        log_message("Process topup error: " . $e->getMessage(), 'error', 'topup.log');
        return ['success' => false, 'message' => 'Gagal memproses top up'];
    }
}


/**
 * Process topup voucher bonus
 */
function process_topup_voucher_bonus(int $userId, string $voucherCode, float $topupAmount): void {
    $voucher = get_voucher_by_code($voucherCode);
    
    if (!$voucher || $voucher['type'] !== VOUCHER_TOPUP_BONUS) {
        return;
    }
    
    $bonus = 0;
    if ($voucher['value_type'] === VALUE_PERCENT) {
        $bonus = $topupAmount * ($voucher['value'] / 100);
    } else {
        $bonus = $voucher['value'];
    }
    
    if ($bonus > 0) {
        credit_wallet($userId, $bonus, WALLET_BALANCE);
        record_transaction($userId, TX_BONUS_VOUCHER, $bonus, WALLET_BALANCE, 
            'Bonus voucher topup: ' . $voucherCode);
        
        create_notification($userId, 'Bonus Voucher', 
            'Anda mendapat bonus ' . format_rupiah($bonus) . ' dari voucher topup.',
            NOTIF_SUCCESS);
    }
}

/**
 * Cancel topup
 */
function cancel_topup(int $topupId, int $userId): array {
    $topup = get_topup($topupId);
    
    if (!$topup || $topup['user_id'] !== $userId) {
        return ['success' => false, 'message' => 'Topup tidak ditemukan'];
    }
    
    if ($topup['status'] !== 'pending') {
        return ['success' => false, 'message' => 'Topup tidak bisa dibatalkan'];
    }
    
    // Cancel at Cashify
    cancel_qris($topup['transaction_id']);
    
    // Update status
    $stmt = db()->prepare("UPDATE topups SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $topupId);
    $stmt->execute();
    
    return ['success' => true, 'message' => 'Topup dibatalkan'];
}

/**
 * Get user topup history
 */
function get_topup_history(int $userId, int $limit = 20): array {
    $stmt = db()->prepare("
        SELECT * FROM topups 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get pending topups (for cron)
 */
function get_pending_topups(): array {
    $stmt = db()->prepare("
        SELECT * FROM topups 
        WHERE status = 'pending' AND expires_at > NOW()
    ");
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Mark expired topups (for cron)
 */
function mark_expired_topups(): int {
    $stmt = db()->prepare("
        UPDATE topups 
        SET status = 'expired' 
        WHERE status = 'pending' AND expires_at <= NOW()
    ");
    $stmt->execute();
    
    return db()->affected_rows;
}
