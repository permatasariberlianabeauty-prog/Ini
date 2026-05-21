<?php
/**
 * NOXARA - Home Menu Grid (8 Menu)
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

$menuItems = [
    ['icon' => 'cpu', 'label' => 'Mining', 'url' => 'pages/mining.php', 'gradient' => 'cyan'],
    ['icon' => 'book-open', 'label' => 'Cara Kerja', 'url' => 'pages/cara_kerja.php', 'gradient' => 'purple'],
    ['icon' => 'crown', 'label' => 'VIP', 'url' => 'pages/vip.php', 'gradient' => 'gold'],
    ['icon' => 'ticket', 'label' => 'Voucher', 'url' => 'pages/voucher.php', 'gradient' => 'pink'],
    ['icon' => 'clock', 'label' => 'Riwayat', 'url' => 'pages/history.php', 'gradient' => 'blue'],
    ['icon' => 'download', 'label' => 'Download App', 'url' => 'pages/download_app.php', 'gradient' => 'green'],
    ['icon' => 'users', 'label' => 'Tim', 'url' => 'pages/team.php', 'gradient' => 'orange'],
    ['icon' => 'gift', 'label' => 'Daily Bonus', 'url' => 'pages/daily_bonus.php', 'gradient' => 'rainbow'],
];
?>
<div class="menu-grid">
    <?php foreach ($menuItems as $item): ?>
    <a href="<?= url($item['url']) ?>" class="menu-item">
        <div class="menu-icon gradient-<?= $item['gradient'] ?>">
            <?= icon($item['icon'], '', 24) ?>
        </div>
        <span class="menu-label"><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>
</div>
