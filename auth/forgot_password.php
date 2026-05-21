<?php
/**
 * NOXARA - Forgot Password Page
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect(url('pages/dashboard.php'));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    // Verify captcha
    $captchaToken = $_POST['captcha_token'] ?? '';
    $captchaPosition = (int) ($_POST['captcha_position'] ?? 0);
    $captchaDuration = (int) ($_POST['captcha_duration'] ?? 0);
    
    $captchaResult = captcha_verify($captchaToken, $captchaPosition, $captchaDuration);
    
    if (!$captchaResult['valid']) {
        $error = $captchaResult['message'];
    } else {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email) || !is_valid_email($email)) {
            $error = 'Masukkan email yang valid';
        } else {
            // Check if email exists
            $stmt = db()->prepare("SELECT id, username FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            
            if ($user) {
                // Generate token
                $token = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                $stmt = db()->prepare("INSERT INTO password_resets (user_id, token, expires_at, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->bind_param("iss", $user['id'], $token, $expiresAt);
                $stmt->execute();
                
                // In production, send email here
                // For now, just show success message
                $success = 'Jika email terdaftar, Anda akan menerima link reset password. Silakan cek inbox atau folder spam.';
            } else {
                // Don't reveal if email exists or not for security
                $success = 'Jika email terdaftar, Anda akan menerima link reset password.';
            }
        }
    }
}

$pageTitle = 'Lupa Password';
require_once INCLUDES_PATH . '/captcha.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0A0E1A">
    <?= csrf_meta() ?>
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Orbitron:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= asset('css/animations.css') ?>?v=<?= APP_VERSION ?>">
</head>
<body class="theme-dark auth-page">
    <div class="aurora-bg">
        <div class="aurora-blob aurora-1"></div>
        <div class="aurora-blob aurora-2"></div>
    </div>
    
    <div class="auth-container">
        <div class="auth-card glass-card">
            <div class="auth-header">
                <a href="<?= url('/') ?>" class="auth-logo">
                    <span class="orbitron">NOXARA</span>
                </a>
                <h1>Lupa Password</h1>
                <p>Masukkan email untuk reset password</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error"><?= icon('alert-circle', '', 18) ?> <?= e($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?= icon('check-circle', '', 18) ?> <?= e($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-wrapper">
                        <?= icon('mail', 'input-icon', 18) ?>
                        <input type="email" id="email" name="email" placeholder="Masukkan email Anda" required>
                    </div>
                </div>
                
                <?= captcha_render() ?>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <?= icon('send', '', 18) ?> <span>Kirim Link Reset</span>
                </button>
            </form>
            
            <div class="auth-footer">
                <p><a href="<?= url('auth/login.php') ?>"><?= icon('arrow-left', '', 16) ?> Kembali ke Login</a></p>
            </div>
        </div>
    </div>
    
    <script src="<?= asset('js/main.js') ?>"></script>
    <script src="<?= asset('js/slider-captcha.js') ?>"></script>
</body>
</html>
