<?php
/**
 * NOXARA - Live Stats Counter Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

// Get base stats from settings (or use defaults)
$baseMemberCount = (int) get_setting('base_member_count', 284751);
$baseTotalWd = (float) get_setting('base_total_withdraw', 15800000000);
$baseTotalTopup = (float) get_setting('base_total_topup', 28400000000);

// Get real stats
$stmt = db()->prepare("SELECT COUNT(*) as cnt FROM users WHERE is_active = 1");
$stmt->execute();
$realMembers = $stmt->get_result()->fetch_assoc()['cnt'];

$stmt = db()->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM withdrawals WHERE status = 'approved'");
$stmt->execute();
$realWd = $stmt->get_result()->fetch_assoc()['total'];

$stmt = db()->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM topups WHERE status = 'paid'");
$stmt->execute();
$realTopup = $stmt->get_result()->fetch_assoc()['total'];

// Combined stats (fake base + real)
$memberCount = $baseMemberCount + $realMembers;
$totalWd = $baseTotalWd + $realWd;
$totalTopup = $baseTotalTopup + $realTopup;
?>
<div class="stats-section">
    <div class="stats-grid">
        <div class="stat-card" data-type="members" data-base="<?= $memberCount ?>">
            <div class="stat-icon"><?= icon('users', '', 24) ?></div>
            <div class="stat-value counter" data-target="<?= $memberCount ?>"><?= number_format($memberCount, 0, ',', '.') ?>+</div>
            <div class="stat-label">Member</div>
        </div>
        
        <div class="stat-card" data-type="withdraw" data-base="<?= $totalWd ?>">
            <div class="stat-icon"><?= icon('trending-up', '', 24) ?></div>
            <div class="stat-value counter" data-target="<?= $totalWd / 1000000 ?>">Rp <?= number_format($totalWd / 1000000, 1, ',', '.') ?>M+</div>
            <div class="stat-label">Total Withdraw</div>
        </div>
        
        <div class="stat-card" data-type="topup" data-base="<?= $totalTopup ?>">
            <div class="stat-icon"><?= icon('plus-circle', '', 24) ?></div>
            <div class="stat-value counter" data-target="<?= $totalTopup / 1000000 ?>">Rp <?= number_format($totalTopup / 1000000, 1, ',', '.') ?>M+</div>
            <div class="stat-label">Total Top Up</div>
        </div>
    </div>
</div>
