<?php
/**
 * NOXARA - Login Page
 */

require_once __DIR__ . '/../config/bootstrap.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect(url('pages/dashboard.php'));
}

$error = '';
$success = flash_get('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Verify captcha
    $captchaToken = $_POST['captcha_token'] ?? '';
    $captchaPosition = (int) ($_POST['captcha_position'] ?? 0);
    $captchaDuration = (int) ($_POST['captcha_duration'] ?? 0);
    
    $captchaResult = captcha_verify($captchaToken, $captchaPosition, $captchaDuration);
    
    if (!$captchaResult['valid']) {
        $error = $captchaResult['message'];
    } elseif (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi';
    } else {
        $result = attempt_login($username, $password);
        
        if ($result['success']) {
            redirect(url('pages/dashboard.php'));
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Login';
require_once INCLUDES_PATH . '/captcha.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0A0E1A">
    <?= csrf_meta() ?>
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
                <h1>Selamat Datang</h1>
                <p>Masuk ke akun Anda</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?= icon('alert-circle', '', 18) ?>
                <span><?= e($error) ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <?= icon('check-circle', '', 18) ?>
                <span><?= e($success) ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form" id="loginForm">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <div class="input-wrapper">
                        <?= icon('user', 'input-icon', 18) ?>
                        <input type="text" id="username" name="username" 
                               placeholder="Masukkan username atau email" 
                               value="<?= e($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <?= icon('lock', 'input-icon', 18) ?>
                        <input type="password" id="password" name="password" 
                               placeholder="Masukkan password" required>
                        <button type="button" class="toggle-password" data-target="password">
                            <?= icon('eye', 'eye-open', 18) ?>
                            <?= icon('eye-off', 'eye-closed hidden', 18) ?>
                        </button>
                    </div>
                </div>
                
                <!-- Slider Captcha -->
                <?= captcha_render() ?>
                
                <div class="form-group form-actions">
                    <a href="<?= url('auth/forgot_password.php') ?>" class="forgot-link">Lupa password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-glow">
                    <?= icon('log-in', '', 18) ?>
                    <span>Masuk</span>
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Belum punya akun? <a href="<?= url('auth/register.php') ?>">Daftar Sekarang</a></p>
            </div>
        </div>
    </div>
    
    <script src="<?= asset('js/main.js') ?>?v=<?= APP_VERSION ?>"></script>
    <script src="<?= asset('js/slider-captcha.js') ?>?v=<?= APP_VERSION ?>"></script>
</body>
</html>
