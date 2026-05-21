<?php
/**
 * NOXARA - Mining API
 */

require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = current_user_id();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'start_mining':
        csrf_verify();
        $userProductId = (int) ($_POST['user_product_id'] ?? 0);
        $result = start_mining($userProductId, $userId);
        json_response($result);
        break;
        
    case 'claim':
        csrf_verify();
        $userProductId = (int) ($_POST['user_product_id'] ?? 0);
        $result = claim_mining_profit($userProductId, $userId);
        json_response($result);
        break;
        
    case 'status':
        $userProductId = (int) ($_GET['user_product_id'] ?? 0);
        $package = get_user_product($userProductId, $userId);
        
        if (!$package) {
            json_response(['success' => false, 'message' => 'Package not found']);
        }
        
        json_response([
            'success' => true,
            'package' => $package,
            'can_mine' => can_mine_today($package),
            'is_finished' => is_mining_finished($package)
        ]);
        break;
        
    case 'active':
        $packages = get_active_packages($userId);
        json_response(['success' => true, 'packages' => $packages]);
        break;
        
    case 'in_progress':
        $mining = get_mining_in_progress($userId);
        json_response(['success' => true, 'mining' => $mining]);
        break;
        
    case 'history':
        $limit = (int) ($_GET['limit'] ?? 30);
        $offset = (int) ($_GET['offset'] ?? 0);
        $history = get_mining_history($userId, $limit, $offset);
        json_response(['success' => true, 'history' => $history]);
        break;
        
    case 'stats':
        $stats = get_mining_stats($userId);
        json_response(['success' => true, 'stats' => $stats]);
        break;
        
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}
