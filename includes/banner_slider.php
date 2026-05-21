<?php
/**
 * NOXARA - Banner Slider Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

// Get active banners
$stmt = db()->prepare("SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 5");
$stmt->execute();
$banners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($banners)) {
    // Default banners if none in database
    $banners = [
        ['image' => 'illustrations/banner-1.svg', 'title' => 'Welcome to NOXARA', 'link' => '#'],
        ['image' => 'illustrations/banner-2.svg', 'title' => 'Start Mining Today', 'link' => 'pages/products.php'],
        ['image' => 'illustrations/banner-3.svg', 'title' => 'Invite Friends', 'link' => 'pages/referral.php'],
    ];
}
?>
<div class="banner-slider" id="bannerSlider">
    <div class="slider-track">
        <?php foreach ($banners as $index => $banner): ?>
        <div class="slider-slide <?= $index === 0 ? 'active' : '' ?>">
            <a href="<?= $banner['link'] ? url($banner['link']) : '#' ?>" class="banner-link">
                <img src="<?= asset('img/' . $banner['image']) ?>" alt="<?= e($banner['title'] ?? 'Banner') ?>" loading="lazy">
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="slider-dots">
        <?php foreach ($banners as $index => $banner): ?>
        <button type="button" class="slider-dot <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>"></button>
        <?php endforeach; ?>
    </div>
</div>
