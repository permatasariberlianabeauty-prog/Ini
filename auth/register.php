<?php
/**
 * NOXARA - Register Page
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (is_logged_in()) {
    redirect(url('pages/dashboard.php'));
}

$error = '';
$referralCode = sanitize($_GET['ref'] ?? '');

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
        $data = [
            'username' => sanitize($_POST['username'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'referral_code' => sanitize($_POST['referral_code'] ?? '')
        ];
        
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if ($data['password'] !== $confirmPassword) {
            $error = 'Konfirmasi password tidak cocok';
        } elseif (!isset($_POST['agree_terms'])) {
            $error = 'Anda harus menyetujui syarat dan ketentuan';
        } else {
            $result = register_user($data);
            
            if ($result['success']) {
                flash_set('success', 'Registrasi berhasil! Silakan login. Bonus Rp 10.000 sudah ditambahkan ke saldo bonus Anda.');
                redirect(url('auth/login.php'));
            } else {
                $error = $result['message'];
            }
        }
    }
}

$pageTitle = 'Daftar';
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
                <h1>Buat Akun</h1>
                <p>Daftar gratis dan dapatkan bonus Rp 10.000!</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?= icon('alert-circle', '', 18) ?>
                <span><?= e($error) ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form" id="registerForm">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <?= icon('user', 'input-icon', 18) ?>
                        <input type="text" id="username" name="username" 
                               placeholder="4-20 karakter, huruf/angka/underscore"
                               pattern="[a-zA-Z0-9_]{4,20}"
                               value="<?= e($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-wrapper">
                        <?= icon('mail', 'input-icon', 18) ?>
                        <input type="email" id="email" name="email" 
                               placeholder="email@contoh.com"
                               value="<?= e($_POST['email'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Nomor HP (Opsional)</label>
                    <div class="input-wrapper">
                        <?= icon('phone', 'input-icon', 18) ?>
                        <input type="tel" id="phone" name="phone" 
                               placeholder="08xxxxxxxxxx"
                               value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <?= icon('lock', 'input-icon', 18) ?>
                            <input type="password" id="password" name="password" 
                                   placeholder="Min. 6 karakter" minlength="6" required>
                            <button type="button" class="toggle-password" data-target="password">
                                <?= icon('eye', 'eye-open', 18) ?>
                                <?= icon('eye-off', 'eye-closed hidden', 18) ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password</label>
                        <div class="input-wrapper">
                            <?= icon('lock', 'input-icon', 18) ?>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   placeholder="Ulangi password" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="referral_code">Kode Referral (Opsional)</label>
                    <div class="input-wrapper">
                        <?= icon('gift', 'input-icon', 18) ?>
                        <input type="text" id="referral_code" name="referral_code" 
                               placeholder="REF-XXXXXXXX"
                               value="<?= e($referralCode ?: ($_POST['referral_code'] ?? '')) ?>">
                    </div>
                </div>
                
                <!-- Slider Captcha -->
                <?= captcha_render() ?>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="agree_terms" required>
                        <span>Saya menyetujui <a href="<?= url('pages/info.php?slug=terms') ?>" target="_blank">Syarat & Ketentuan</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-glow">
                    <?= icon('user-plus', '', 18) ?>
                    <span>Daftar Sekarang</span>
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk</a></p>
            </div>
        </div>
    </div>
    
    <script src="<?= asset('js/main.js') ?>?v=<?= APP_VERSION ?>"></script>
    <script src="<?= asset('js/slider-captcha.js') ?>?v=<?= APP_VERSION ?>"></script>
</body>
</html>
