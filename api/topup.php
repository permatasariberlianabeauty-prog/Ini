<?php
/**
 * NOXARA - Topup API
 */

require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = current_user_id();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        csrf_verify();
        $amount = (int) ($_POST['amount'] ?? 0);
        $voucherCode = sanitize($_POST['voucher_code'] ?? '');
        
        // Validate amount
        if ($amount < TOPUP_MIN || $amount > TOPUP_MAX) {
            json_response(['success' => false, 'message' => 'Nominal tidak valid']);
        }
        
        // Generate QRIS
        $qrisResult = generate_qris($amount);
        if (!$qrisResult['success']) {
            json_response($qrisResult);
        }
        
        // Create topup record
        $topupId = create_topup($userId, $amount, $qrisResult['data'], $voucherCode);
        
        json_response([
            'success' => true,
            'topup_id' => $topupId,
            'qr_string' => $qrisResult['data']['qr_string'],
            'total_amount' => $qrisResult['data']['totalAmount'],
            'transaction_id' => $qrisResult['data']['transactionId']
        ]);
        break;
        
    case 'status':
        $topupId = (int) ($_GET['id'] ?? 0);
        $topup = get_topup($topupId);
        
        if (!$topup || $topup['user_id'] !== $userId) {
            json_response(['success' => false, 'message' => 'Topup not found']);
        }
        
        // If still pending, check with Cashify
        if ($topup['status'] === 'pending') {
            $statusResult = check_qris_status($topup['transaction_id']);
            
            if ($statusResult['success'] && $statusResult['status'] === 'paid') {
                // Process successful topup
                process_topup_success($topupId);
                $topup['status'] = 'paid';
            }
        }
        
        json_response([
            'success' => true,
            'status' => $topup['status'],
            'topup' => $topup
        ]);
        break;
        
    case 'cancel':
        csrf_verify();
        $topupId = (int) ($_POST['id'] ?? 0);
        $result = cancel_topup($topupId, $userId);
        json_response($result);
        break;
        
    case 'validate_voucher':
        $code = sanitize($_GET['code'] ?? '');
        $amount = (int) ($_GET['amount'] ?? 0);
        $result = validate_voucher($code, $userId, VOUCHER_TOPUP_BONUS, $amount);
        json_response($result);
        break;
        
    case 'history':
        $history = get_topup_history($userId);
        json_response(['success' => true, 'history' => $history]);
        break;
        
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}
