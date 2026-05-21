<?php
/**
 * NOXARA - Greeting Card Component (Saldo Card)
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

$user = current_user();
if (!$user) return;

$totalBalance = $user['balance'] + $user['bonus_balance'];
$greeting = get_greeting();
?>
<div class="greeting-section">
    <div class="greeting-header">
        <div class="greeting-text">
            <span class="greeting-hi">Halo, <?= e($user['username']) ?> <?= icon('crown', 'vip-icon vip-' . $user['vip_level'], 16) ?></span>
            <span class="greeting-time"><?= $greeting ?>!</span>
        </div>
        <div class="greeting-actions">
            <a href="<?= url('pages/notifications.php') ?>" class="icon-btn notif-btn" id="notifBtn">
                <?= icon('bell', '', 22) ?>
                <?php if ($unreadNotifs > 0): ?>
                <span class="notif-badge"><?= $unreadNotifs > 9 ? '9+' : $unreadNotifs ?></span>
                <?php endif; ?>
            </a>
            <button type="button" class="icon-btn menu-btn" id="menuBtn">
                <?= icon('menu', '', 22) ?>
            </button>
        </div>
    </div>
    
    <!-- Balance Card -->
    <div class="balance-card glass-card">
        <div class="balance-card-bg">
            <div class="card-pattern"></div>
        </div>
        <div class="balance-header">
            <span class="balance-label">Saldo Tersedia</span>
            <button type="button" class="eye-toggle" id="balanceToggle">
                <?= icon('eye', 'eye-open', 18) ?>
                <?= icon('eye-off', 'eye-closed hidden', 18) ?>
            </button>
        </div>
        <div class="balance-amount" id="balanceAmount">
            <span class="amount-visible"><?= format_rupiah($totalBalance) ?></span>
            <span class="amount-hidden hidden">Rp ********</span>
        </div>
        <div class="balance-actions">
            <a href="<?= url('pages/withdraw.php') ?>" class="btn btn-glass">
                <?= icon('arrow-up-right', '', 18) ?>
                <span>Tarik</span>
            </a>
            <a href="<?= url('pages/topup.php') ?>" class="btn btn-primary btn-glow">
                <?= icon('plus', '', 18) ?>
                <span>Isi Ulang</span>
            </a>
        </div>
    </div>
</div>
