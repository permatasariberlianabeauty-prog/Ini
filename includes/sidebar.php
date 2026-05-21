<?php
/**
 * NOXARA - Sidebar Drawer Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

$user = current_user();
?>
<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar Drawer -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <span class="brand-text orbitron">NOXARA</span>
        </div>
        <button type="button" class="sidebar-close" id="sidebarClose">
            <?= icon('x', '', 24) ?>
        </button>
    </div>
    
    <?php if ($user): ?>
    <div class="sidebar-user">
        <div class="user-avatar">
            <img src="<?= $user['avatar'] ? url('uploads/avatars/' . $user['avatar']) : asset('img/illustrations/avatar-default.svg') ?>" alt="Avatar">
            <span class="vip-badge vip-<?= $user['vip_level'] ?>">VIP <?= $user['vip_level'] ?></span>
        </div>
        <div class="user-info">
            <h4><?= e($user['username']) ?></h4>
            <p class="user-balance"><?= format_rupiah($user['balance'] + $user['bonus_balance']) ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-title">Menu Utama</span>
            <a href="<?= url('pages/dashboard.php') ?>" class="nav-link">
                <?= icon('home', '', 20) ?> <span>Dashboard</span>
            </a>
            <a href="<?= url('pages/mining.php') ?>" class="nav-link">
                <?= icon('cpu', '', 20) ?> <span>Mining Center</span>
            </a>
            <a href="<?= url('pages/products.php') ?>" class="nav-link">
                <?= icon('package', '', 20) ?> <span>Produk</span>
            </a>
            <a href="<?= url('pages/my_packages.php') ?>" class="nav-link">
                <?= icon('layers', '', 20) ?> <span>Paket Saya</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">Keuangan</span>
            <a href="<?= url('pages/topup.php') ?>" class="nav-link">
                <?= icon('plus-circle', '', 20) ?> <span>Top Up</span>
            </a>
            <a href="<?= url('pages/withdraw.php') ?>" class="nav-link">
                <?= icon('credit-card', '', 20) ?> <span>Withdraw</span>
            </a>
            <a href="<?= url('pages/history.php') ?>" class="nav-link">
                <?= icon('clock', '', 20) ?> <span>Riwayat</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">Bonus & Reward</span>
            <a href="<?= url('pages/daily_bonus.php') ?>" class="nav-link">
                <?= icon('gift', '', 20) ?> <span>Daily Bonus</span>
            </a>
            <a href="<?= url('pages/voucher.php') ?>" class="nav-link">
                <?= icon('ticket', '', 20) ?> <span>Voucher</span>
            </a>
            <a href="<?= url('pages/referral.php') ?>" class="nav-link">
                <?= icon('users', '', 20) ?> <span>Referral</span>
            </a>
        </div>
        
        <div class="nav-section">
            <span class="nav-section-title">Lainnya</span>
            <a href="<?= url('pages/vip.php') ?>" class="nav-link">
                <?= icon('crown', '', 20) ?> <span>VIP</span>
            </a>
            <a href="<?= url('pages/leaderboard.php') ?>" class="nav-link">
                <?= icon('award', '', 20) ?> <span>Leaderboard</span>
            </a>
            <a href="<?= url('pages/cara_kerja.php') ?>" class="nav-link">
                <?= icon('book-open', '', 20) ?> <span>Cara Kerja</span>
            </a>
            <a href="<?= url('pages/contact.php') ?>" class="nav-link">
                <?= icon('message-circle', '', 20) ?> <span>Bantuan</span>
            </a>
        </div>
    </nav>
    
    <?php if ($user): ?>
    <div class="sidebar-footer">
        <a href="<?= url('auth/logout.php') ?>" class="btn btn-outline-danger btn-block">
            <?= icon('log-out', '', 18) ?> Keluar
        </a>
    </div>
    <?php endif; ?>
</aside>
