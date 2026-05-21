<?php
/**
 * NOXARA - Wallet API
 */

require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$userId = current_user_id();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'balance':
        $wallet = get_wallet($userId);
        json_response([
            'success' => true,
            'balance' => $wallet['balance'] ?? 0,
            'bonus_balance' => $wallet['bonus_balance'] ?? 0,
            'hold_balance' => $wallet['hold_balance'] ?? 0,
            'total' => ($wallet['balance'] ?? 0) + ($wallet['bonus_balance'] ?? 0),
            'withdrawable' => get_withdrawable_balance($userId)
        ]);
        break;
        
    case 'can_withdraw':
        $result = can_withdraw($userId);
        json_response($result);
        break;
        
    case 'validate_voucher':
        $code = sanitize($_GET['code'] ?? '');
        $amount = (float) ($_GET['amount'] ?? 0);
        $productId = isset($_GET['product_id']) ? (int) $_GET['product_id'] : null;
        $type = $_GET['type'] ?? VOUCHER_PRODUCT_DISCOUNT;
        
        $result = validate_voucher($code, $userId, $type, $amount, $productId);
        json_response($result);
        break;
        
    case 'redeem_voucher':
        csrf_verify();
        $code = sanitize($_POST['code'] ?? '');
        $result = redeem_cash_voucher($userId, $code);
        json_response($result);
        break;
        
    case 'transactions':
        $limit = (int) ($_GET['limit'] ?? 20);
        $offset = (int) ($_GET['offset'] ?? 0);
        $type = $_GET['type'] ?? null;
        
        $transactions = get_user_transactions($userId, $limit, $offset, $type);
        $total = get_transaction_count($userId, $type);
        
        json_response([
            'success' => true,
            'transactions' => $transactions,
            'total' => $total
        ]);
        break;
        
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}
