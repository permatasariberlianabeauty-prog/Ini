<?php
/**
 * NOXARA - Reset Password Page
 */

require_once __DIR__ . '/../config/bootstrap.php';

$token = sanitize($_GET['token'] ?? '');
$error = '';
$success = '';
$validToken = false;
$userId = null;

// Verify token
if ($token) {
    $stmt = db()->prepare("
        SELECT pr.*, u.username 
        FROM password_resets pr
        JOIN users u ON pr.user_id = u.id
        WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used_at IS NULL
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();
    
    if ($reset) {
        $validToken = true;
        $userId = $reset['user_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    csrf_verify();
    
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($password !== $confirmPassword) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
        
        $stmt = db()->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        $stmt->execute();
        
        // Mark token as used
        $stmt = db()->prepare("UPDATE password_resets SET used_at = NOW() WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        
        flash_set('success', 'Password berhasil diubah! Silakan login.');
        redirect(url('auth/login.php'));
    }
}

$pageTitle = 'Reset Password';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0A0E1A">
    <?= csrf_meta() ?>
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Orbitron:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/animations.css') ?>">
</head>
<body class="theme-dark auth-page">
    <div class="aurora-bg"><div class="aurora-blob aurora-1"></div><div class="aurora-blob aurora-2"></div></div>
    
    <div class="auth-container">
        <div class="auth-card glass-card">
            <div class="auth-header">
                <a href="<?= url('/') ?>" class="auth-logo"><span class="orbitron">NOXARA</span></a>
                <h1>Reset Password</h1>
            </div>
            
            <?php if (!$validToken): ?>
            <div class="alert alert-error">
                <?= icon('alert-circle', '', 18) ?>
                Link reset password tidak valid atau sudah kadaluarsa.
            </div>
            <div class="auth-footer">
                <a href="<?= url('auth/forgot_password.php') ?>" class="btn btn-outline">Minta Link Baru</a>
            </div>
            <?php else: ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error"><?= icon('alert-circle', '', 18) ?> <?= e($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label for="password">Password Baru</label>
                    <div class="input-wrapper">
                        <?= icon('lock', 'input-icon', 18) ?>
                        <input type="password" id="password" name="password" placeholder="Min. 6 karakter" minlength="6" required>
                        <button type="button" class="toggle-password" data-target="password">
                            <?= icon('eye', 'eye-open', 18) ?><?= icon('eye-off', 'eye-closed hidden', 18) ?>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <div class="input-wrapper">
                        <?= icon('lock', 'input-icon', 18) ?>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <?= icon('check', '', 18) ?> <span>Simpan Password</span>
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
