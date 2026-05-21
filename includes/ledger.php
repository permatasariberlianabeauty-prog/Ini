<?php
/**
 * NOXARA - Transaction Ledger Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Record transaction
 */
function record_transaction(
    int $userId,
    string $type,
    float $amount,
    string $walletType = WALLET_BALANCE,
    string $description = '',
    ?int $referenceId = null,
    string $referenceType = ''
): int {
    $stmt = db()->prepare("
        INSERT INTO transactions (user_id, type, amount, wallet_type, description, reference_id, reference_type, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("isdssss", $userId, $type, $amount, $walletType, $description, $referenceId, $referenceType);
    $stmt->execute();
    
    $transactionId = db()->insert_id;
    
    // Also record in ledger
    record_ledger_entry($userId, $transactionId, $type, $amount, $walletType, $description);
    
    return $transactionId;
}

/**
 * Record ledger entry (double-entry style)
 */
function record_ledger_entry(
    int $userId,
    int $transactionId,
    string $type,
    float $amount,
    string $walletType,
    string $description
): void {
    // Get balance after
    $wallet = get_wallet($userId);
    $balanceAfter = match($walletType) {
        WALLET_BONUS => $wallet['bonus_balance'] ?? 0,
        WALLET_HOLD => $wallet['hold_balance'] ?? 0,
        default => $wallet['balance'] ?? 0
    };
    
    $stmt = db()->prepare("
        INSERT INTO transaction_ledger (user_id, transaction_id, type, amount, wallet_type, balance_after, description, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iisdsds", $userId, $transactionId, $type, $amount, $walletType, $balanceAfter, $description);
    $stmt->execute();
}


/**
 * Get user transactions
 */
function get_user_transactions(int $userId, int $limit = 20, int $offset = 0, ?string $type = null): array {
    $sql = "SELECT * FROM transactions WHERE user_id = ?";
    $params = [$userId];
    $types = "i";
    
    if ($type) {
        $sql .= " AND type = ?";
        $params[] = $type;
        $types .= "s";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
    
    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get transaction count
 */
function get_transaction_count(int $userId, ?string $type = null): int {
    $sql = "SELECT COUNT(*) as count FROM transactions WHERE user_id = ?";
    $params = [$userId];
    $types = "i";
    
    if ($type) {
        $sql .= " AND type = ?";
        $params[] = $type;
        $types .= "s";
    }
    
    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc()['count'];
}

/**
 * Get ledger entries
 */
function get_ledger_entries(int $userId, int $limit = 50): array {
    $stmt = db()->prepare("
        SELECT * FROM transaction_ledger 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get transaction by ID
 */
function get_transaction(int $transactionId): ?array {
    $stmt = db()->prepare("SELECT * FROM transactions WHERE id = ?");
    $stmt->bind_param("i", $transactionId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}
