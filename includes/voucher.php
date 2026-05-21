<?php
/**
 * NOXARA - Voucher Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get voucher by code
 */
function get_voucher_by_code(string $code): ?array {
    $code = strtoupper(trim($code));
    $stmt = db()->prepare("SELECT * FROM vouchers WHERE code = ? AND status = 'active'");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Validate voucher
 */
function validate_voucher(string $code, int $userId, string $type, float $amount = 0, ?int $productId = null): array {
    $voucher = get_voucher_by_code($code);
    
    if (!$voucher) {
        return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan'];
    }
    
    // Check type
    if ($voucher['type'] !== $type) {
        return ['valid' => false, 'message' => 'Voucher tidak berlaku untuk transaksi ini'];
    }
    
    // Check expired
    if ($voucher['expires_at'] && strtotime($voucher['expires_at']) < time()) {
        return ['valid' => false, 'message' => 'Voucher sudah kadaluarsa'];
    }
    
    // Check max uses
    if ($voucher['max_uses'] > 0 && $voucher['used_count'] >= $voucher['max_uses']) {
        return ['valid' => false, 'message' => 'Voucher sudah habis digunakan'];
    }
    
    // Check user max uses
    $stmt = db()->prepare("SELECT COUNT(*) as cnt FROM user_vouchers WHERE user_id = ? AND voucher_id = ?");
    $stmt->bind_param("ii", $userId, $voucher['id']);
    $stmt->execute();
    $userUses = $stmt->get_result()->fetch_assoc()['cnt'];
    
    if ($voucher['max_per_user'] > 0 && $userUses >= $voucher['max_per_user']) {
        return ['valid' => false, 'message' => 'Anda sudah menggunakan voucher ini'];
    }
    
    // Check VIP level
    $stmt = db()->prepare("SELECT vip_level FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $userVip = $user['vip_level'];
    
    if ($voucher['min_vip'] !== null && $userVip < $voucher['min_vip']) {
        return ['valid' => false, 'message' => 'Voucher hanya untuk VIP ' . $voucher['min_vip'] . ' ke atas'];
    }
    
    if ($voucher['max_vip'] !== null && $userVip > $voucher['max_vip']) {
        return ['valid' => false, 'message' => 'Voucher tidak berlaku untuk level VIP Anda'];
    }
    
    // Check min purchase
    if ($voucher['min_purchase'] > 0 && $amount < $voucher['min_purchase']) {
        return ['valid' => false, 'message' => 'Minimal transaksi ' . format_rupiah($voucher['min_purchase'])];
    }
    
    // Check applicable products
    if ($productId && $voucher['applicable_products']) {
        $products = json_decode($voucher['applicable_products'], true);
        if (!empty($products) && !in_array($productId, $products)) {
            return ['valid' => false, 'message' => 'Voucher tidak berlaku untuk produk ini'];
        }
    }
    
    // Calculate discount/bonus
    $discount = 0;
    if ($voucher['value_type'] === VALUE_PERCENT) {
        $discount = $amount * ($voucher['value'] / 100);
        if ($voucher['max_discount'] > 0) {
            $discount = min($discount, $voucher['max_discount']);
        }
    } else {
        $discount = $voucher['value'];
    }
    
    return [
        'valid' => true,
        'voucher' => $voucher,
        'discount' => $discount,
        'message' => 'Voucher valid!'
    ];
}


/**
 * Use voucher (mark as used)
 */
function use_voucher(int $voucherId, int $userId, float $discountAmount, ?int $transactionId = null): bool {
    db()->begin_transaction();
    
    try {
        // Record user usage
        $stmt = db()->prepare("
            INSERT INTO user_vouchers (user_id, voucher_id, discount_amount, transaction_id, used_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iidi", $userId, $voucherId, $discountAmount, $transactionId);
        $stmt->execute();
        
        // Update voucher used count
        $stmt = db()->prepare("UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?");
        $stmt->bind_param("i", $voucherId);
        $stmt->execute();
        
        db()->commit();
        return true;
        
    } catch (Exception $e) {
        db()->rollback();
        return false;
    }
}

/**
 * Redeem cash voucher
 */
function redeem_cash_voucher(int $userId, string $code): array {
    $validation = validate_voucher($code, $userId, VOUCHER_CASH_REDEEM);
    
    if (!$validation['valid']) {
        return ['success' => false, 'message' => $validation['message']];
    }
    
    $voucher = $validation['voucher'];
    $amount = $voucher['value'];
    $walletType = $voucher['wallet_target'] ?? WALLET_BALANCE;
    
    db()->begin_transaction();
    
    try {
        // Credit to wallet
        credit_wallet($userId, $amount, $walletType);
        
        // Record transaction
        $txId = record_transaction($userId, TX_BONUS_VOUCHER, $amount, $walletType, 
            'Redeem voucher: ' . $code);
        
        // Mark voucher used
        use_voucher($voucher['id'], $userId, $amount, $txId);
        
        db()->commit();
        
        create_notification($userId, 'Voucher Berhasil', 
            'Anda mendapat ' . format_rupiah($amount) . ' dari voucher.',
            NOTIF_SUCCESS);
        
        return ['success' => true, 'message' => 'Voucher berhasil diklaim!', 'amount' => $amount];
        
    } catch (Exception $e) {
        db()->rollback();
        return ['success' => false, 'message' => 'Gagal mengklaim voucher'];
    }
}

/**
 * Get user voucher history
 */
function get_user_voucher_history(int $userId, int $limit = 20): array {
    $stmt = db()->prepare("
        SELECT uv.*, v.code, v.type, v.value, v.value_type
        FROM user_vouchers uv
        JOIN vouchers v ON uv.voucher_id = v.id
        WHERE uv.user_id = ?
        ORDER BY uv.used_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
