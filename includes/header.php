<?php
/**
 * NOXARA - Header Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

$pageTitle = $pageTitle ?? APP_NAME;
$currentUser = current_user();
$unreadNotifs = $currentUser ? get_unread_count($currentUser['id']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0A0E1A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <?= csrf_meta() ?>
    
    <title><?= e($pageTitle) ?> - <?= APP_NAME ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&family=Orbitron:wght@600;700;800&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= asset('css/animations.css') ?>?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= asset('css/mobile.css') ?>?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= asset('css/premium.css') ?>?v=<?= APP_VERSION ?>">
    
    <!-- PWA -->
    <link rel="manifest" href="<?= url('manifest.json') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/pwa/icon-192.svg') ?>">
    <link rel="apple-touch-icon" href="<?= asset('img/pwa/icon-192.svg') ?>">
</head>
<body class="theme-dark">
    <!-- Aurora Background -->
    <div class="aurora-bg">
        <div class="aurora-blob aurora-1"></div>
        <div class="aurora-blob aurora-2"></div>
        <div class="aurora-blob aurora-3"></div>
    </div>
    
    <!-- Main App Container -->
    <div class="app-container">
