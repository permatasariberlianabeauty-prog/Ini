<?php
/**
 * NOXARA - Captcha API
 */

define('NOXARA_ACCESS', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        // Generate captcha
        $targetX = rand(80, 280);
        $tolerance = 8;
        $token = bin2hex(random_bytes(32));
        $expires = time() + 300;
        
        $_SESSION['captcha'] = [
            'token' => $token,
            'target_x' => $targetX,
            'tolerance' => $tolerance,
            'expires' => $expires
        ];
        
        echo json_encode([
            'success' => true,
            'token' => $token,
            'target_x' => $targetX
        ]);
        break;
        
    case 'verify':
        $token = $_POST['token'] ?? '';
        $position = (int) ($_POST['position'] ?? 0);
        $duration = (int) ($_POST['duration'] ?? 0);
        
        if (!isset($_SESSION['captcha'])) {
            echo json_encode(['valid' => false, 'message' => 'Captcha not found']);
            exit;
        }
        
        $captcha = $_SESSION['captcha'];
        
        // Validate
        if (!hash_equals($captcha['token'], $token)) {
            echo json_encode(['valid' => false, 'message' => 'Invalid token']);
            exit;
        }
        
        if (time() > $captcha['expires']) {
            unset($_SESSION['captcha']);
            echo json_encode(['valid' => false, 'message' => 'Captcha expired']);
            exit;
        }
        
        $diff = abs($position - $captcha['target_x']);
        if ($diff > $captcha['tolerance']) {
            echo json_encode(['valid' => false, 'message' => 'Position incorrect']);
            exit;
        }
        
        if ($duration < 300) {
            echo json_encode(['valid' => false, 'message' => 'Too fast']);
            exit;
        }
        
        unset($_SESSION['captcha']);
        echo json_encode(['valid' => true, 'message' => 'Success']);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
