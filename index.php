<?php
/**
 * NOXARA - Landing Page
 * Premium Investment Mining Platform
 */

define('NOXARA_ACCESS', true);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/constants.php';

$pageTitle = APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0A0E1A">
    <meta name="description" content="NOXARA - Platform investasi mining digital terpercaya di Indonesia. Invest Smarter, Grow Faster.">
    
    <title><?= APP_NAME ?> - <?= $pageTitle ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&family=Orbitron:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/animations.css?v=<?= APP_VERSION ?>">
    
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/svg+xml" href="<?= ASSETS_URL ?>/img/pwa/icon-192.svg">
</head>
<body class="theme-dark landing-page">
    <!-- Aurora Background -->
    <div class="aurora-bg">
        <div class="aurora-blob aurora-1"></div>
        <div class="aurora-blob aurora-2"></div>
        <div class="aurora-blob aurora-3"></div>
    </div>
    
    <!-- Header -->
    <header class="landing-header">
        <nav class="landing-nav">
            <a href="/" class="nav-brand">
                <span class="orbitron">NOXARA</span>
            </a>
            <div class="nav-actions">
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm">Masuk</a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Daftar</a>
            </div>
        </nav>
    </header>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">
                <span class="gradient-text">Invest Smarter</span>
                <br>Grow Faster
            </h1>
            <p class="hero-subtitle">
                Platform investasi mining digital #1 di Indonesia. 
                Mulai dengan Rp 50.000 dan dapatkan profit harian hingga 120%!
            </p>
            <div class="hero-cta">
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-lg btn-glow">
                    Mulai Sekarang
                </a>
                <a href="#how-it-works" class="btn btn-glass btn-lg">
                    Cara Kerja
                </a>
            </div>
            <div class="hero-bonus">
                <span class="bonus-badge">BONUS</span>
                <span>Dapatkan Rp 10.000 saat mendaftar!</span>
            </div>
        </div>
        
        <!-- Floating Stats -->
        <div class="hero-stats">
            <div class="stat-float">
                <span class="stat-value">284.751+</span>
                <span class="stat-label">Member</span>
            </div>
            <div class="stat-float">
                <span class="stat-value">Rp 15.8M+</span>
                <span class="stat-label">Withdrawn</span>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section class="features-section" id="features">
        <h2 class="section-title">Mengapa NOXARA?</h2>
        <div class="features-grid">
            <div class="feature-card glass-card">
                <div class="feature-icon gradient-cyan">
                    <svg width="32" height="32"><use href="<?= ASSETS_URL ?>/img/icons/icons.svg#shield"></use></svg>
                </div>
                <h3>100% Aman</h3>
                <p>Dana Anda terlindungi dengan enkripsi tingkat tinggi</p>
            </div>
            <div class="feature-card glass-card">
                <div class="feature-icon gradient-gold">
                    <svg width="32" height="32"><use href="<?= ASSETS_URL ?>/img/icons/icons.svg#trending-up"></use></svg>
                </div>
                <h3>Profit Tinggi</h3>
                <p>ROI hingga 120% dalam 30 hari</p>
            </div>
            <div class="feature-card glass-card">
                <div class="feature-icon gradient-purple">
                    <svg width="32" height="32"><use href="<?= ASSETS_URL ?>/img/icons/icons.svg#zap"></use></svg>
                </div>
                <h3>Withdraw Cepat</h3>
                <p>Pencairan dana dalam hitungan jam</p>
            </div>
            <div class="feature-card glass-card">
                <div class="feature-icon gradient-green">
                    <svg width="32" height="32"><use href="<?= ASSETS_URL ?>/img/icons/icons.svg#users"></use></svg>
                </div>
                <h3>Bonus Referral</h3>
                <p>Dapatkan komisi hingga 3 level</p>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-content glass-card">
            <h2>Siap Memulai Investasi?</h2>
            <p>Bergabung dengan ratusan ribu member yang sudah merasakan profit</p>
            <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-lg btn-glow">
                Daftar Gratis Sekarang
            </a>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="landing-footer">
        <div class="footer-content">
            <div class="footer-brand">
                <span class="orbitron">NOXARA</span>
                <p><?= APP_TAGLINE ?></p>
            </div>
            <div class="footer-links">
                <a href="<?= BASE_URL ?>/pages/info.php?slug=terms">Syarat & Ketentuan</a>
                <a href="<?= BASE_URL ?>/pages/info.php?slug=privacy">Kebijakan Privasi</a>
                <a href="<?= BASE_URL ?>/pages/contact.php">Kontak</a>
            </div>
            <div class="footer-copyright">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="<?= ASSETS_URL ?>/js/main.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
