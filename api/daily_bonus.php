<?php
/**
 * NOXARA - Daily Bonus API
 */

require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = current_user_id();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'claim_checkin':
        csrf_verify();
        $result = claim_checkin($userId);
        json_response($result);
        break;
        
    case 'spin':
        csrf_verify();
        $isPaid = ($_POST['paid'] ?? '0') === '1';
        $result = spin_wheel($userId, $isPaid);
        json_response($result);
        break;
        
    case 'mystery_box':
        csrf_verify();
        $boxType = $_POST['type'] ?? 'free';
        $result = open_mystery_box($userId, $boxType);
        json_response($result);
        break;
        
    case 'coin_hunt_start':
        csrf_verify();
        $result = start_coin_hunt($userId);
        json_response($result);
        break;
        
    case 'coin_hunt_finish':
        csrf_verify();
        $token = $_POST['token'] ?? '';
        $coins = (int) ($_POST['coins'] ?? 0);
        $result = finish_coin_hunt($userId, $token, $coins);
        json_response($result);
        break;
        
    case 'claim_quest':
        csrf_verify();
        $questId = $_POST['quest_id'] ?? '';
        $result = claim_quest_reward($userId, $questId);
        json_response($result);
        break;
        
    case 'status':
        $checkin = get_checkin_status($userId);
        $quests = get_quest_progress($userId);
        json_response([
            'success' => true,
            'checkin' => $checkin,
            'quests' => $quests
        ]);
        break;
        
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}
