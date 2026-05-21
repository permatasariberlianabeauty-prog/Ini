<?php
/**
 * NOXARA - Notification Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Create notification
 */
function create_notification(int $userId, string $title, string $message, string $type = NOTIF_INFO, ?string $link = null): int {
    $stmt = db()->prepare("
        INSERT INTO notifications (user_id, title, message, type, link, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("issss", $userId, $title, $message, $type, $link);
    $stmt->execute();
    
    return db()->insert_id;
}

/**
 * Create notification for all users
 */
function create_broadcast_notification(string $title, string $message, string $type = NOTIF_SYSTEM): void {
    $stmt = db()->prepare("
        INSERT INTO notifications (user_id, title, message, type, is_broadcast, created_at)
        SELECT id, ?, ?, ?, 1, NOW() FROM users WHERE is_active = 1
    ");
    $stmt->bind_param("sss", $title, $message, $type);
    $stmt->execute();
}

/**
 * Get user notifications
 */
function get_notifications(int $userId, int $limit = 20, bool $unreadOnly = false): array {
    $sql = "SELECT * FROM notifications WHERE user_id = ?";
    if ($unreadOnly) {
        $sql .= " AND is_read = 0";
    }
    $sql .= " ORDER BY created_at DESC LIMIT ?";
    
    $stmt = db()->prepare($sql);
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}


/**
 * Get unread notification count
 */
function get_unread_count(int $userId): int {
    $stmt = db()->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc()['count'];
}

/**
 * Mark notification as read
 */
function mark_notification_read(int $notificationId, int $userId): bool {
    $stmt = db()->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notificationId, $userId);
    return $stmt->execute();
}

/**
 * Mark all notifications as read
 */
function mark_all_notifications_read(int $userId): bool {
    $stmt = db()->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $userId);
    return $stmt->execute();
}

/**
 * Delete notification
 */
function delete_notification(int $notificationId, int $userId): bool {
    $stmt = db()->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notificationId, $userId);
    return $stmt->execute();
}

/**
 * Delete old notifications (cleanup)
 */
function cleanup_old_notifications(int $daysOld = 30): int {
    $stmt = db()->prepare("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
    $stmt->bind_param("i", $daysOld);
    $stmt->execute();
    
    return db()->affected_rows;
}

// Notification helper functions for specific events
function notify_topup_success(int $userId, float $amount): void {
    create_notification(
        $userId,
        'Top Up Berhasil',
        'Top up sebesar ' . format_rupiah($amount) . ' berhasil ditambahkan ke saldo Anda.',
        NOTIF_SUCCESS,
        '/pages/history.php'
    );
}

function notify_withdraw_approved(int $userId, float $amount): void {
    create_notification(
        $userId,
        'Penarikan Disetujui',
        'Penarikan sebesar ' . format_rupiah($amount) . ' telah disetujui dan sedang diproses.',
        NOTIF_SUCCESS,
        '/pages/history.php'
    );
}

function notify_withdraw_rejected(int $userId, float $amount, string $reason): void {
    create_notification(
        $userId,
        'Penarikan Ditolak',
        'Penarikan sebesar ' . format_rupiah($amount) . ' ditolak. Alasan: ' . $reason,
        NOTIF_WARNING,
        '/pages/history.php'
    );
}

function notify_mining_profit(int $userId, float $amount, string $productName): void {
    create_notification(
        $userId,
        'Profit Mining',
        'Profit ' . format_rupiah($amount) . ' dari ' . $productName . ' telah dikreditkan.',
        NOTIF_SUCCESS,
        '/pages/mining.php'
    );
}

function notify_vip_upgrade(int $userId, int $newLevel): void {
    create_notification(
        $userId,
        'VIP Naik Level!',
        'Selamat! Anda telah naik ke VIP Level ' . $newLevel . '.',
        NOTIF_SUCCESS,
        '/pages/vip.php'
    );
}

function notify_referral_commission(int $userId, float $amount, string $fromUser): void {
    create_notification(
        $userId,
        'Komisi Referral',
        'Anda mendapat komisi ' . format_rupiah($amount) . ' dari aktivitas ' . $fromUser . '.',
        NOTIF_SUCCESS,
        '/pages/referral.php'
    );
}
