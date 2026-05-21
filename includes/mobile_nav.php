<?php
/**
 * NOXARA - Mobile Bottom Navigation
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!-- Bottom Navigation -->
<nav class="bottom-nav">
    <a href="<?= url('pages/dashboard.php') ?>" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
        <?= icon('home', 'nav-icon', 24) ?>
        <span>Home</span>
    </a>
    
    <a href="<?= url('pages/products.php') ?>" class="nav-item <?= $currentPage === 'products.php' ? 'active' : '' ?>">
        <?= icon('package', 'nav-icon', 24) ?>
        <span>Produk</span>
    </a>
    
    <!-- FAB Center -->
    <div class="nav-fab-wrapper">
        <button type="button" class="nav-fab" id="fabTrigger">
            <?= icon('plus', 'fab-icon', 28) ?>
        </button>
    </div>
    
    <a href="<?= url('pages/referral.php') ?>" class="nav-item <?= $currentPage === 'referral.php' ? 'active' : '' ?>">
        <?= icon('users', 'nav-icon', 24) ?>
        <span>Referral</span>
    </a>
    
    <a href="<?= url('pages/profile.php') ?>" class="nav-item <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
        <?= icon('user', 'nav-icon', 24) ?>
        <span>Akun</span>
    </a>
</nav>

<!-- FAB Sheet -->
<div class="fab-sheet-overlay" id="fabOverlay"></div>
<div class="fab-sheet" id="fabSheet">
    <div class="fab-sheet-handle"></div>
    <div class="fab-sheet-header">
        <h3>Menu Cepat</h3>
    </div>
    <div class="fab-sheet-grid">
        <a href="<?= url('pages/products.php') ?>" class="fab-sheet-item">
            <div class="fab-item-icon gradient-cyan">
                <?= icon('shopping-cart', '', 24) ?>
            </div>
            <span>Beli Paket</span>
        </a>
        <a href="<?= url('pages/my_packages.php') ?>" class="fab-sheet-item">
            <div class="fab-item-icon gradient-purple">
                <?= icon('layers', '', 24) ?>
            </div>
            <span>Paket Aktif</span>
        </a>
        <a href="<?= url('pages/mining.php') ?>" class="fab-sheet-item">
            <div class="fab-item-icon gradient-gold">
                <?= icon('zap', '', 24) ?>
            </div>
            <span>Klaim Profit</span>
        </a>
        <a href="<?= url('pages/withdraw.php') ?>" class="fab-sheet-item">
            <div class="fab-item-icon gradient-green">
                <?= icon('credit-card', '', 24) ?>
            </div>
            <span>Withdraw</span>
        </a>
        <a href="<?= url('pages/voucher.php') ?>" class="fab-sheet-item">
            <div class="fab-item-icon gradient-pink">
                <?= icon('ticket', '', 24) ?>
            </div>
            <span>Voucher</span>
        </a>
        <a href="<?= url('pages/contact.php') ?>" class="fab-sheet-item">
            <div class="fab-item-icon gradient-blue">
                <?= icon('message-circle', '', 24) ?>
            </div>
            <span>Kontak</span>
        </a>
    </div>
</div>
