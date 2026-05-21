<?php
/**
 * NOXARA - Activity Feed Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Add activity to feed
 */
function add_activity_feed(int $userId, string $type, float $amount = 0, string $extra = ''): void {
    // Get username
    $stmt = db()->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) return;
    
    $maskedName = mask_username($user['username']);
    
    $messages = [
        ACTIVITY_TOPUP => $maskedName . ' baru topup ' . format_rupiah($amount),
        ACTIVITY_WITHDRAW => $maskedName . ' baru WD ' . format_rupiah($amount),
        ACTIVITY_MINING => $maskedName . ' baru klaim ' . format_rupiah($amount),
        ACTIVITY_PURCHASE => $maskedName . ' baru beli paket ' . $extra,
        ACTIVITY_VIP_UPGRADE => $maskedName . ' naik VIP ' . (int)$amount,
        ACTIVITY_REFERRAL => $maskedName . ' dapat komisi ' . format_rupiah($amount),
    ];
    
    $message = $messages[$type] ?? $maskedName . ' melakukan aktivitas';
    
    $stmt = db()->prepare("INSERT INTO activity_feed (user_id, type, message, amount, is_real, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
    $stmt->bind_param("issd", $userId, $type, $message, $amount);
    $stmt->execute();
}

/**
 * Get activity feed
 */
function get_activity_feed(int $limit = 20): array {
    $stmt = db()->prepare("
        SELECT * FROM activity_feed 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Generate fake activity (for cron)
 */
function generate_fake_activity(): void {
    $names = ['A***a', 'B***i', 'C***a', 'D***n', 'E***i', 'F***a', 'G***o', 'H***n', 'I***a', 'J***i'];
    $types = [
        ['type' => ACTIVITY_TOPUP, 'min' => 50000, 'max' => 500000],
        ['type' => ACTIVITY_MINING, 'min' => 1000, 'max' => 50000],
        ['type' => ACTIVITY_WITHDRAW, 'min' => 100000, 'max' => 1000000],
    ];
    
    $name = $names[array_rand($names)];
    $typeData = $types[array_rand($types)];
    $amount = rand($typeData['min'], $typeData['max']);
    $amount = round($amount / 1000) * 1000; // Round to nearest 1000
    
    $messages = [
        ACTIVITY_TOPUP => $name . ' baru topup ' . format_rupiah($amount),
        ACTIVITY_MINING => $name . ' baru klaim ' . format_rupiah($amount),
        ACTIVITY_WITHDRAW => $name . ' baru WD ' . format_rupiah($amount),
    ];
    
    $stmt = db()->prepare("INSERT INTO activity_feed (type, message, amount, is_real, created_at) VALUES (?, ?, ?, 0, NOW())");
    $stmt->bind_param("ssd", $typeData['type'], $messages[$typeData['type']], $amount);
    $stmt->execute();
}
