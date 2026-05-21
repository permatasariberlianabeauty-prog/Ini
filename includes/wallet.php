<?php
/**
 * NOXARA - Wallet Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get user wallet
 */
function get_wallet(int $userId): ?array {
    $stmt = db()->prepare("SELECT * FROM user_wallets WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get total balance (balance + bonus_balance)
 */
function get_total_balance(int $userId): float {
    $wallet = get_wallet($userId);
    if (!$wallet) return 0;
    return $wallet['balance'] + $wallet['bonus_balance'];
}

/**
 * Get available balance for withdrawal (only main balance, and bonus must be 0)
 */
function get_withdrawable_balance(int $userId): float {
    $wallet = get_wallet($userId);
    if (!$wallet) return 0;
    
    // Cannot withdraw if bonus_balance > 0
    if ($wallet['bonus_balance'] > 0) {
        return 0;
    }
    
    return $wallet['balance'] - $wallet['hold_balance'];
}

/**
 * Credit to wallet
 */
function credit_wallet(int $userId, float $amount, string $walletType = WALLET_BALANCE): bool {
    $column = match($walletType) {
        WALLET_BONUS => 'bonus_balance',
        WALLET_HOLD => 'hold_balance',
        default => 'balance'
    };
    
    $stmt = db()->prepare("UPDATE user_wallets SET {$column} = {$column} + ?, updated_at = NOW() WHERE user_id = ?");
    $stmt->bind_param("di", $amount, $userId);
    return $stmt->execute();
}


/**
 * Debit from wallet
 */
function debit_wallet(int $userId, float $amount, string $walletType = WALLET_BALANCE): bool {
    $column = match($walletType) {
        WALLET_BONUS => 'bonus_balance',
        WALLET_HOLD => 'hold_balance',
        default => 'balance'
    };
    
    $stmt = db()->prepare("UPDATE user_wallets SET {$column} = {$column} - ?, updated_at = NOW() WHERE user_id = ? AND {$column} >= ?");
    $stmt->bind_param("did", $amount, $userId, $amount);
    $stmt->execute();
    
    return db()->affected_rows > 0;
}

/**
 * Spend for purchase - debit bonus first, then balance
 */
function spend_for_purchase(int $userId, float $amount): array {
    $wallet = get_wallet($userId);
    if (!$wallet) {
        return ['success' => false, 'message' => 'Wallet tidak ditemukan'];
    }
    
    $totalAvailable = $wallet['balance'] + $wallet['bonus_balance'];
    if ($totalAvailable < $amount) {
        return ['success' => false, 'message' => 'Saldo tidak mencukupi'];
    }
    
    db()->begin_transaction();
    
    try {
        $fromBonus = 0;
        $fromBalance = 0;
        
        // Deduct from bonus_balance first
        if ($wallet['bonus_balance'] > 0) {
            $fromBonus = min($wallet['bonus_balance'], $amount);
            debit_wallet($userId, $fromBonus, WALLET_BONUS);
            $amount -= $fromBonus;
        }
        
        // Deduct remaining from balance
        if ($amount > 0) {
            $fromBalance = $amount;
            debit_wallet($userId, $fromBalance, WALLET_BALANCE);
        }
        
        db()->commit();
        
        return [
            'success' => true,
            'from_bonus' => $fromBonus,
            'from_balance' => $fromBalance
        ];
        
    } catch (Exception $e) {
        db()->rollback();
        return ['success' => false, 'message' => 'Gagal memproses pembayaran'];
    }
}


/**
 * Hold balance for withdrawal
 */
function hold_balance(int $userId, float $amount): bool {
    $wallet = get_wallet($userId);
    if (!$wallet || $wallet['balance'] < $amount) {
        return false;
    }
    
    db()->begin_transaction();
    
    try {
        debit_wallet($userId, $amount, WALLET_BALANCE);
        credit_wallet($userId, $amount, WALLET_HOLD);
        db()->commit();
        return true;
    } catch (Exception $e) {
        db()->rollback();
        return false;
    }
}

/**
 * Release hold balance (for rejected withdrawal)
 */
function release_hold(int $userId, float $amount): bool {
    db()->begin_transaction();
    
    try {
        debit_wallet($userId, $amount, WALLET_HOLD);
        credit_wallet($userId, $amount, WALLET_BALANCE);
        db()->commit();
        return true;
    } catch (Exception $e) {
        db()->rollback();
        return false;
    }
}

/**
 * Complete withdrawal (remove from hold)
 */
function complete_withdrawal(int $userId, float $amount): bool {
    return debit_wallet($userId, $amount, WALLET_HOLD);
}

/**
 * Update total earned
 */
function update_total_earned(int $userId, float $amount): void {
    $stmt = db()->prepare("UPDATE user_wallets SET total_earned = total_earned + ? WHERE user_id = ?");
    $stmt->bind_param("di", $amount, $userId);
    $stmt->execute();
}

/**
 * Update total withdrawn
 */
function update_total_withdrawn(int $userId, float $amount): void {
    $stmt = db()->prepare("UPDATE user_wallets SET total_withdrawn = total_withdrawn + ? WHERE user_id = ?");
    $stmt->bind_param("di", $amount, $userId);
    $stmt->execute();
}

/**
 * Check if user can withdraw (bonus_balance must be 0)
 */
function can_withdraw(int $userId): array {
    $wallet = get_wallet($userId);
    
    if (!$wallet) {
        return ['can' => false, 'reason' => 'Wallet tidak ditemukan'];
    }
    
    if ($wallet['bonus_balance'] > 0) {
        return [
            'can' => false, 
            'reason' => 'Anda masih memiliki saldo bonus sebesar ' . format_rupiah($wallet['bonus_balance']) . '. Gunakan saldo bonus terlebih dahulu untuk membeli paket sebelum melakukan penarikan.'
        ];
    }
    
    return ['can' => true, 'balance' => $wallet['balance'] - $wallet['hold_balance']];
}
