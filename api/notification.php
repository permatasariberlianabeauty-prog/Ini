<?php
/**
 * NOXARA - Notification API
 */

require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = current_user_id();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'unread_count':
        $count = get_unread_count($userId);
        json_response(['success' => true, 'count' => $count]);
        break;
        
    case 'list':
        $limit = (int) ($_GET['limit'] ?? 20);
        $unreadOnly = ($_GET['unread'] ?? '0') === '1';
        $notifications = get_notifications($userId, $limit, $unreadOnly);
        json_response(['success' => true, 'notifications' => $notifications]);
        break;
        
    case 'mark_read':
        csrf_verify();
        $notifId = (int) ($_POST['id'] ?? 0);
        
        if ($notifId) {
            mark_notification_read($notifId, $userId);
        } else {
            mark_all_notifications_read($userId);
        }
        
        json_response(['success' => true]);
        break;
        
    case 'delete':
        csrf_verify();
        $notifId = (int) ($_POST['id'] ?? 0);
        delete_notification($notifId, $userId);
        json_response(['success' => true]);
        break;
        
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}
