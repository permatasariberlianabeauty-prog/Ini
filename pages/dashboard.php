<?php
/**
 * NOXARA - Dashboard (Home)
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$user = current_user();
$pageTitle = 'Dashboard';

// Get mining in progress
$miningInProgress = get_mining_in_progress($user['id']);

// Get daily check-in status
$checkinStatus = get_checkin_status($user['id']);

// Get unread notifications
$unreadNotifs = get_unread_count($user['id']);

include INCLUDES_PATH . '/header.php';
include INCLUDES_PATH . '/sidebar.php';
?>

<main class="main-content has-bottom-nav">
    <!-- Live Ticker -->
    <div class="live-ticker">
        <div class="ticker-track">
            <span class="ticker-item">284.751+ Member Aktif</span>
            <span class="ticker-separator">*</span>
            <span class="ticker-item">Rp 15.8M+ Total Withdraw</span>
            <span class="ticker-separator">*</span>
            <span class="ticker-item">100% Profit Terjamin</span>
            <span class="ticker-separator">*</span>
        </div>
    </div>
    
    <!-- Greeting & Balance Card -->
    <?php include INCLUDES_PATH . '/greeting_card.php'; ?>
    
    <!-- Mining Status Bar (if any mining in progress) -->
    <?php if (!empty($miningInProgress)): ?>
    <div class="mining-status-bar">
        <?php foreach ($miningInProgress as $mining): ?>
        <a href="<?= url('pages/mining.php') ?>" class="mining-status-item pulse-glow">
            <?= icon('cpu', '', 18) ?>
            <span><?= e($mining['product_name']) ?>:</span>
            <span class="countdown" data-end="<?= $mining['mining_finished_at'] ?>">Menghitung...</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Daily Check-in Strip -->
    <div class="checkin-strip glass-card">
        <div class="checkin-header">
            <span class="checkin-title"><?= icon('calendar', '', 18) ?> Check-in Harian</span>
            <span class="checkin-streak"><?= $checkinStatus['streak'] ?> hari berturut</span>
        </div>
        <div class="checkin-days">
            <?php 
            $rewards = $checkinStatus['rewards'];
            for ($i = 1; $i <= 7; $i++): 
                $isDone = $i < $checkinStatus['current_day'] || (!$checkinStatus['can_claim'] && $i <= $checkinStatus['current_day']);
                $isCurrent = $checkinStatus['can_claim'] && $i === $checkinStatus['current_day'];
            ?>
            <div class="checkin-day <?= $isDone ? 'done' : '' ?> <?= $isCurrent ? 'current' : '' ?>">
                <span class="day-num">H<?= $i ?></span>
                <span class="day-reward"><?= format_rupiah($rewards[$i], false) ?></span>
                <?php if ($isDone): ?>
                <?= icon('check', 'check-icon', 14) ?>
                <?php endif; ?>
            </div>
            <?php endfor; ?>
        </div>
        <?php if ($checkinStatus['can_claim']): ?>
        <button type="button" class="btn btn-sm btn-primary claim-checkin-btn" id="claimCheckin">
            Klaim +<?= format_rupiah($checkinStatus['today_reward']) ?>
        </button>
        <?php else: ?>
        <span class="checkin-done">Sudah diklaim hari ini</span>
        <?php endif; ?>
    </div>

    
    <!-- Spin Wheel Banner -->
    <a href="<?= url('pages/daily_bonus.php#spin') ?>" class="spin-banner glass-card">
        <div class="spin-icon rotating-slow"><?= icon('rotate-cw', '', 32) ?></div>
        <div class="spin-text">
            <span class="spin-title">Spin & Menang!</span>
            <span class="spin-desc">1x Free Spin Setiap Hari</span>
        </div>
        <?= icon('chevron-right', '', 20) ?>
    </a>
    
    <!-- 8 Menu Grid -->
    <section class="section">
        <?php include INCLUDES_PATH . '/home_menu_grid.php'; ?>
    </section>
    
    <!-- Daily Quest Preview -->
    <section class="section">
        <div class="section-header">
            <h3 class="section-title"><?= icon('target', '', 20) ?> Misi Harian</h3>
            <a href="<?= url('pages/daily_bonus.php#quest') ?>" class="section-link">Lihat Semua</a>
        </div>
        <div class="quest-preview glass-card">
            <?php 
            $quests = get_quest_progress($user['id']);
            $completed = count(array_filter($quests, fn($q) => $q['completed']));
            ?>
            <div class="quest-progress-bar">
                <div class="progress-fill" style="width: <?= ($completed / count($quests)) * 100 ?>%"></div>
            </div>
            <span class="quest-progress-text"><?= $completed ?>/<?= count($quests) ?> Misi Selesai</span>
        </div>
    </section>
    
    <!-- Leaderboard Preview -->
    <section class="section">
        <div class="section-header">
            <h3 class="section-title"><?= icon('award', '', 20) ?> Top Miner Hari Ini</h3>
            <a href="<?= url('pages/leaderboard.php') ?>" class="section-link">Lihat Semua</a>
        </div>
        <div class="leaderboard-preview glass-card">
            <?php $topMiners = get_top_miners('daily', 3); ?>
            <?php foreach ($topMiners as $index => $miner): ?>
            <div class="leader-item">
                <span class="leader-rank rank-<?= $index + 1 ?>"><?= $index + 1 ?></span>
                <span class="leader-name"><?= mask_username($miner['username']) ?></span>
                <span class="leader-profit"><?= format_rupiah($miner['total_profit']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($topMiners)): ?>
            <p class="empty-text">Belum ada data</p>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Banner Slider -->
    <section class="section">
        <?php include INCLUDES_PATH . '/banner_slider.php'; ?>
    </section>
    
    <!-- Live Stats -->
    <section class="section">
        <?php include INCLUDES_PATH . '/stats_live.php'; ?>
    </section>
    
    <!-- Activity Feed -->
    <section class="section">
        <?php include INCLUDES_PATH . '/activity_feed_render.php'; ?>
    </section>
    
    <!-- Trust Badges -->
    <section class="section">
        <?php include INCLUDES_PATH . '/trust_badges.php'; ?>
    </section>
    
    <!-- Bottom Spacing for Nav -->
    <div class="bottom-spacing"></div>
</main>

<?php include INCLUDES_PATH . '/mobile_nav.php'; ?>

<script>
// Check-in claim
document.getElementById('claimCheckin')?.addEventListener('click', async function() {
    const btn = this;
    btn.disabled = true;
    btn.innerHTML = 'Memproses...';
    
    try {
        const res = await fetch('<?= url('api/daily_bonus.php?action=claim_checkin') ?>', {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': APP.csrfToken}
        });
        const data = await res.json();
        
        if (data.success) {
            showToast('success', data.message);
            confetti();
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message);
            btn.disabled = false;
            btn.innerHTML = 'Klaim +<?= format_rupiah($checkinStatus['today_reward']) ?>';
        }
    } catch (e) {
        showToast('error', 'Terjadi kesalahan');
        btn.disabled = false;
    }
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
