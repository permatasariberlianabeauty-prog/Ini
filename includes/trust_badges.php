<?php
/**
 * NOXARA - Trust Badges Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}
?>
<div class="trust-badges">
    <div class="badge-item">
        <?= icon('shield', '', 20) ?>
        <span>SSL Secured</span>
    </div>
    <div class="badge-item">
        <?= icon('lock', '', 20) ?>
        <span>Encrypted</span>
    </div>
    <div class="badge-item">
        <?= icon('check-circle', '', 20) ?>
        <span>Verified</span>
    </div>
</div>
