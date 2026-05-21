<?php
/**
 * NOXARA - Activity Feed Render Component
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

$activities = get_activity_feed(15);
?>
<div class="activity-feed-section">
    <div class="section-header">
        <h3 class="section-title">
            <?= icon('activity', '', 20) ?>
            <span>Live Activity</span>
        </h3>
    </div>
    
    <div class="activity-feed" id="activityFeed">
        <?php foreach ($activities as $activity): ?>
        <div class="activity-item" data-id="<?= $activity['id'] ?>">
            <span class="activity-dot <?= $activity['type'] ?>"></span>
            <span class="activity-message"><?= e($activity['message']) ?></span>
            <span class="activity-time"><?= time_ago($activity['created_at']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
