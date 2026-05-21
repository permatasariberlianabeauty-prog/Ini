<?php
/**
 * NOXARA - Daily Bonus Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Get daily check-in status
 */
function get_checkin_status(int $userId): array {
    $stmt = db()->prepare("SELECT last_checkin_date, current_streak FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $lastCheckin = $user['last_checkin_date'];
    $streak = $user['current_streak'];
    
    // Check if already claimed today
    $canClaim = $lastCheckin !== $today;
    
    // Check if streak should reset
    if ($lastCheckin && $lastCheckin !== $yesterday && $lastCheckin !== $today) {
        $streak = 0;
    }
    
    // Get rewards for 7 days
    $rewards = get_checkin_rewards();
    $currentDay = min(($streak % 7) + 1, 7);
    
    return [
        'can_claim' => $canClaim,
        'current_day' => $canClaim ? $currentDay : ($currentDay > 1 ? $currentDay - 1 : 7),
        'streak' => $streak,
        'rewards' => $rewards,
        'today_reward' => $canClaim ? ($rewards[$currentDay] ?? 100) : 0,
        'last_checkin' => $lastCheckin
    ];
}

/**
 * Get check-in rewards for 7 days
 */
function get_checkin_rewards(): array {
    return [
        1 => 100,
        2 => 200,
        3 => 300,
        4 => 400,
        5 => 500,
        6 => 1000,
        7 => 2000
    ];
}


/**
 * Claim daily check-in
 */
function claim_checkin(int $userId): array {
    $status = get_checkin_status($userId);
    
    if (!$status['can_claim']) {
        return ['success' => false, 'message' => 'Anda sudah check-in hari ini'];
    }
    
    $reward = $status['today_reward'];
    $newStreak = $status['streak'] + 1;
    $today = date('Y-m-d');
    
    db()->begin_transaction();
    
    try {
        // Update user
        $stmt = db()->prepare("UPDATE users SET last_checkin_date = ?, current_streak = ? WHERE id = ?");
        $stmt->bind_param("sii", $today, $newStreak, $userId);
        $stmt->execute();
        
        // Credit reward
        credit_wallet($userId, $reward, WALLET_BALANCE);
        
        // Record
        $stmt = db()->prepare("INSERT INTO daily_checkins (user_id, day_number, reward_amount, checkin_date) VALUES (?, ?, ?, ?)");
        $dayNum = (($newStreak - 1) % 7) + 1;
        $stmt->bind_param("iids", $userId, $dayNum, $reward, $today);
        $stmt->execute();
        
        // Transaction
        record_transaction($userId, TX_BONUS_DAILY, $reward, WALLET_BALANCE, 'Check-in hari ke-' . $dayNum);
        
        db()->commit();
        
        return [
            'success' => true,
            'message' => 'Check-in berhasil!',
            'reward' => $reward,
            'streak' => $newStreak,
            'day' => $dayNum
        ];
        
    } catch (Exception $e) {
        db()->rollback();
        return ['success' => false, 'message' => 'Gagal check-in'];
    }
}

/**
 * Spin wheel
 */
function spin_wheel(int $userId, bool $isPaid = false): array {
    $today = date('Y-m-d');
    
    // Check free spin
    if (!$isPaid) {
        $stmt = db()->prepare("
            SELECT COUNT(*) as cnt FROM spin_logs 
            WHERE user_id = ? AND DATE(created_at) = ? AND is_paid = 0
        ");
        $stmt->bind_param("is", $userId, $today);
        $stmt->execute();
        $count = $stmt->get_result()->fetch_assoc()['cnt'];
        
        if ($count >= 1) {
            return ['success' => false, 'message' => 'Free spin hari ini sudah digunakan'];
        }
    } else {
        // Deduct spin cost
        $cost = 5000;
        if (!debit_wallet($userId, $cost, WALLET_BALANCE)) {
            return ['success' => false, 'message' => 'Saldo tidak cukup'];
        }
        record_transaction($userId, TX_PURCHASE, -$cost, WALLET_BALANCE, 'Beli spin wheel');
    }
    
    // Get prizes with probability
    $prizes = get_spin_prizes();
    $prize = select_prize_by_probability($prizes);
    
    db()->begin_transaction();
    
    try {
        // Credit prize
        credit_wallet($userId, $prize['amount'], WALLET_BALANCE);
        
        // Log
        $stmt = db()->prepare("INSERT INTO spin_logs (user_id, prize_id, amount, is_paid, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iidi", $userId, $prize['id'], $prize['amount'], $isPaid);
        $stmt->execute();
        
        // Transaction
        record_transaction($userId, TX_BONUS_DAILY, $prize['amount'], WALLET_BALANCE, 'Hadiah spin wheel');
        
        db()->commit();
        
        return [
            'success' => true,
            'prize' => $prize,
            'message' => 'Selamat! Anda mendapat ' . format_rupiah($prize['amount'])
        ];
        
    } catch (Exception $e) {
        db()->rollback();
        return ['success' => false, 'message' => 'Gagal spin'];
    }
}

/**
 * Get spin prizes
 */
function get_spin_prizes(): array {
    $stmt = db()->prepare("SELECT * FROM spin_prizes WHERE is_active = 1 ORDER BY probability DESC");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Select prize by probability
 */
function select_prize_by_probability(array $prizes): array {
    $total = array_sum(array_column($prizes, 'probability'));
    $random = mt_rand(1, $total * 100) / 100;
    
    $cumulative = 0;
    foreach ($prizes as $prize) {
        $cumulative += $prize['probability'];
        if ($random <= $cumulative) {
            return $prize;
        }
    }
    
    return end($prizes);
}


/**
 * Open mystery box
 */
function open_mystery_box(int $userId, string $boxType = 'free'): array {
    $today = date('Y-m-d');
    
    if ($boxType === 'free') {
        $stmt = db()->prepare("
            SELECT COUNT(*) as cnt FROM mystery_box_logs 
            WHERE user_id = ? AND DATE(created_at) = ? AND box_type = 'free'
        ");
        $stmt->bind_param("is", $userId, $today);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()['cnt'] >= 1) {
            return ['success' => false, 'message' => 'Free mystery box hari ini sudah digunakan'];
        }
    } else {
        $cost = $boxType === 'premium' ? 25000 : 5000;
        if (!debit_wallet($userId, $cost, WALLET_BALANCE)) {
            return ['success' => false, 'message' => 'Saldo tidak cukup'];
        }
        record_transaction($userId, TX_PURCHASE, -$cost, WALLET_BALANCE, 'Beli mystery box ' . $boxType);
    }
    
    // Get random reward
    $rewards = [100, 200, 300, 500, 1000, 2000];
    if ($boxType === 'premium') {
        $rewards = [500, 1000, 2000, 3000, 5000];
    }
    $reward = $rewards[array_rand($rewards)];
    
    // Credit
    credit_wallet($userId, $reward, WALLET_BALANCE);
    
    // Log
    $stmt = db()->prepare("INSERT INTO mystery_box_logs (user_id, box_type, reward_amount, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("isd", $userId, $boxType, $reward);
    $stmt->execute();
    
    record_transaction($userId, TX_BONUS_DAILY, $reward, WALLET_BALANCE, 'Hadiah mystery box');
    
    return ['success' => true, 'reward' => $reward, 'message' => 'Anda mendapat ' . format_rupiah($reward)];
}

/**
 * Coin hunt game - start
 */
function start_coin_hunt(int $userId): array {
    $today = date('Y-m-d');
    
    // Check daily limit
    $stmt = db()->prepare("
        SELECT COALESCE(SUM(total_earned), 0) as earned 
        FROM coin_hunt_logs 
        WHERE user_id = ? AND DATE(created_at) = ?
    ");
    $stmt->bind_param("is", $userId, $today);
    $stmt->execute();
    $earned = $stmt->get_result()->fetch_assoc()['earned'];
    
    if ($earned >= 2000) {
        return ['success' => false, 'message' => 'Limit harian tercapai (Rp 2.000)'];
    }
    
    $token = bin2hex(random_bytes(16));
    $_SESSION['coin_hunt_token'] = $token;
    $_SESSION['coin_hunt_start'] = time();
    
    return ['success' => true, 'token' => $token, 'remaining_limit' => 2000 - $earned];
}

/**
 * Coin hunt game - finish
 */
function finish_coin_hunt(int $userId, string $token, int $coinsCollected): array {
    if (!isset($_SESSION['coin_hunt_token']) || $_SESSION['coin_hunt_token'] !== $token) {
        return ['success' => false, 'message' => 'Sesi tidak valid'];
    }
    
    $startTime = $_SESSION['coin_hunt_start'] ?? 0;
    $duration = time() - $startTime;
    
    // Validate (30 seconds game)
    if ($duration < 25 || $duration > 60) {
        return ['success' => false, 'message' => 'Waktu tidak valid'];
    }
    
    // Max 40 coins in 30 seconds
    $coinsCollected = min($coinsCollected, 40);
    $reward = $coinsCollected * 50; // 50 per coin
    $reward = min($reward, 2000); // Max 2000 per game
    
    // Credit
    credit_wallet($userId, $reward, WALLET_BALANCE);
    
    // Log
    $stmt = db()->prepare("INSERT INTO coin_hunt_logs (user_id, coins_collected, total_earned, duration, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iidi", $userId, $coinsCollected, $reward, $duration);
    $stmt->execute();
    
    record_transaction($userId, TX_BONUS_DAILY, $reward, WALLET_BALANCE, 'Hadiah coin hunt');
    
    unset($_SESSION['coin_hunt_token'], $_SESSION['coin_hunt_start']);
    
    return ['success' => true, 'reward' => $reward, 'coins' => $coinsCollected];
}

/**
 * Get quest progress
 */
function get_quest_progress(int $userId): array {
    $today = date('Y-m-d');
    
    $quests = [
        ['id' => 'login', 'name' => 'Login Hari Ini', 'reward' => 100, 'completed' => true],
        ['id' => 'mining', 'name' => 'Klaim 1 Mining', 'reward' => 200, 'completed' => false],
        ['id' => 'view_products', 'name' => 'Lihat Halaman Produk', 'reward' => 100, 'completed' => false],
        ['id' => 'share_referral', 'name' => 'Share Referral', 'reward' => 500, 'completed' => false],
        ['id' => 'topup', 'name' => 'Top Up Min Rp 50rb', 'reward' => 2000, 'completed' => false]
    ];
    
    // Check each quest
    $stmt = db()->prepare("SELECT quest_id FROM user_quest_progress WHERE user_id = ? AND DATE(completed_at) = ?");
    $stmt->bind_param("is", $userId, $today);
    $stmt->execute();
    $completed = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $completedIds = array_column($completed, 'quest_id');
    
    foreach ($quests as &$quest) {
        $quest['completed'] = in_array($quest['id'], $completedIds);
    }
    
    return $quests;
}

/**
 * Claim quest reward
 */
function claim_quest_reward(int $userId, string $questId): array {
    $quests = get_quest_progress($userId);
    $quest = null;
    
    foreach ($quests as $q) {
        if ($q['id'] === $questId) {
            $quest = $q;
            break;
        }
    }
    
    if (!$quest || !$quest['completed']) {
        return ['success' => false, 'message' => 'Quest belum selesai'];
    }
    
    // Check if already claimed
    $today = date('Y-m-d');
    $stmt = db()->prepare("
        SELECT id FROM user_quest_progress 
        WHERE user_id = ? AND quest_id = ? AND DATE(completed_at) = ? AND is_claimed = 1
    ");
    $stmt->bind_param("iss", $userId, $questId, $today);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Hadiah sudah diklaim'];
    }
    
    // Claim
    credit_wallet($userId, $quest['reward'], WALLET_BALANCE);
    
    $stmt = db()->prepare("UPDATE user_quest_progress SET is_claimed = 1 WHERE user_id = ? AND quest_id = ? AND DATE(completed_at) = ?");
    $stmt->bind_param("iss", $userId, $questId, $today);
    $stmt->execute();
    
    record_transaction($userId, TX_BONUS_DAILY, $quest['reward'], WALLET_BALANCE, 'Hadiah quest: ' . $quest['name']);
    
    return ['success' => true, 'reward' => $quest['reward']];
}
