-- =============================================
-- NOXARA DATABASE SCHEMA
-- Digital Mining Investment Platform
-- Version: 2.0
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

-- =============================================
-- ADMIN USERS
-- =============================================
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('superadmin','admin','cs','finance') DEFAULT 'admin',
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- USERS
-- =============================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `pin` VARCHAR(255) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `referral_code` VARCHAR(20) NOT NULL UNIQUE,
  `referred_by` INT UNSIGNED DEFAULT NULL,
  `vip_level` TINYINT UNSIGNED DEFAULT 0,
  `total_topup` DECIMAL(20,2) DEFAULT 0.00,
  `is_active` TINYINT(1) DEFAULT 1,
  `is_blocked` TINYINT(1) DEFAULT 0,
  `birthday` DATE DEFAULT NULL,
  `theme_pref` ENUM('dark','light','auto') DEFAULT 'dark',
  `sound_enabled` TINYINT(1) DEFAULT 1,
  `last_checkin_date` DATE DEFAULT NULL,
  `current_streak` INT UNSIGNED DEFAULT 0,
  `mining_streak` INT UNSIGNED DEFAULT 0,
  `two_factor_enabled` TINYINT(1) DEFAULT 0,
  `two_factor_secret` VARCHAR(255) DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `login_attempts` TINYINT UNSIGNED DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_referral` (`referral_code`),
  INDEX `idx_referred_by` (`referred_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- USER WALLETS
-- =============================================
CREATE TABLE IF NOT EXISTS `user_wallets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `balance` DECIMAL(20,2) DEFAULT 0.00,
  `bonus_balance` DECIMAL(20,2) DEFAULT 0.00,
  `hold_balance` DECIMAL(20,2) DEFAULT 0.00,
  `total_earned` DECIMAL(20,2) DEFAULT 0.00,
  `total_withdrawn` DECIMAL(20,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- VIP SYSTEM
-- =============================================
CREATE TABLE IF NOT EXISTS `vip_levels` (
  `id` TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `level` TINYINT UNSIGNED NOT NULL UNIQUE,
  `name` VARCHAR(50) NOT NULL,
  `min_topup` DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  `min_withdraw` DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  `withdraw_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `benefits` TEXT,
  `badge_color` VARCHAR(7) DEFAULT '#00D4FF',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vip_codes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `target_vip_level` TINYINT UNSIGNED NOT NULL,
  `max_uses` INT UNSIGNED DEFAULT 1,
  `used_count` INT UNSIGNED DEFAULT 0,
  `expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vip_code_uses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `vip_code_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- PRODUCTS & CATEGORIES
-- =============================================
CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `icon` VARCHAR(50),
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `price` DECIMAL(20,2) NOT NULL,
  `daily_profit` DECIMAL(20,2) NOT NULL,
  `duration_days` INT DEFAULT 30,
  `roi_percent` DECIMAL(5,2) DEFAULT 0,
  `min_vip` TINYINT UNSIGNED DEFAULT 0,
  `image` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `is_featured` TINYINT(1) DEFAULT 0,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `product_categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- USER PRODUCTS (PURCHASED PACKAGES)
-- =============================================
CREATE TABLE IF NOT EXISTS `user_products` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `paid_amount` DECIMAL(20,2) NOT NULL,
  `paid_from_balance` DECIMAL(20,2) DEFAULT 0,
  `paid_from_bonus` DECIMAL(20,2) DEFAULT 0,
  `voucher_discount` DECIMAL(20,2) DEFAULT 0,
  `days_claimed` INT UNSIGNED DEFAULT 0,
  `total_profit_claimed` DECIMAL(20,2) DEFAULT 0,
  `status` ENUM('active','completed','cancelled') DEFAULT 'active',
  `mining_state` ENUM('idle','mining','done') DEFAULT 'idle',
  `mining_started_at` DATETIME DEFAULT NULL,
  `mining_finished_at` DATETIME DEFAULT NULL,
  `last_mining_date` DATE DEFAULT NULL,
  `started_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_status` (`user_id`, `status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- MINING LOGS
-- =============================================
CREATE TABLE IF NOT EXISTS `mining_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `user_product_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `profit_amount` DECIMAL(20,2) NOT NULL,
  `status` ENUM('mining','done','missed') DEFAULT 'mining',
  `started_at` DATETIME DEFAULT NULL,
  `finished_at` DATETIME DEFAULT NULL,
  `mining_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_date` (`user_id`, `mining_date`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- TOPUPS
-- =============================================
CREATE TABLE IF NOT EXISTS `topups` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `total_amount` DECIMAL(20,2) NOT NULL,
  `unique_nominal` DECIMAL(10,2) DEFAULT 0,
  `transaction_id` VARCHAR(100) NOT NULL,
  `qr_string` TEXT,
  `voucher_code` VARCHAR(50) DEFAULT NULL,
  `voucher_bonus` DECIMAL(20,2) DEFAULT 0,
  `status` ENUM('pending','paid','expired','cancelled') DEFAULT 'pending',
  `expires_at` DATETIME NOT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_transaction` (`transaction_id`),
  INDEX `idx_user_status` (`user_id`, `status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- WITHDRAWALS
-- =============================================
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `bank_account_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `fee_amount` DECIMAL(20,2) DEFAULT 0,
  `net_amount` DECIMAL(20,2) NOT NULL,
  `status` ENUM('pending','processing','approved','rejected') DEFAULT 'pending',
  `admin_note` TEXT DEFAULT NULL,
  `processed_by` INT UNSIGNED DEFAULT NULL,
  `processed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_status` (`user_id`, `status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- BANK ACCOUNTS
-- =============================================
CREATE TABLE IF NOT EXISTS `bank_accounts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `bank_name` VARCHAR(100) NOT NULL,
  `account_name` VARCHAR(100) NOT NULL,
  `account_number` VARCHAR(50) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  `is_verified` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TRANSACTIONS & LEDGER
-- =============================================
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `wallet_type` VARCHAR(20) DEFAULT 'balance',
  `description` VARCHAR(255) DEFAULT NULL,
  `reference_id` INT UNSIGNED DEFAULT NULL,
  `reference_type` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_type` (`user_id`, `type`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transaction_ledger` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `transaction_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `wallet_type` VARCHAR(20) DEFAULT 'balance',
  `balance_after` DECIMAL(20,2) DEFAULT 0,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- REFERRALS & COMMISSIONS
-- =============================================
CREATE TABLE IF NOT EXISTS `referrals` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `referrer_id` INT UNSIGNED NOT NULL,
  `level` TINYINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_referrer` (`user_id`, `referrer_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`referrer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `referrer_id` INT UNSIGNED NOT NULL,
  `level` TINYINT UNSIGNED NOT NULL,
  `purchase_amount` DECIMAL(20,2) NOT NULL,
  `rate` DECIMAL(5,2) NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `user_product_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('pending','paid') DEFAULT 'paid',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_referrer` (`referrer_id`),
  FOREIGN KEY (`referrer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- VOUCHERS
-- =============================================
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `type` ENUM('product_discount','topup_bonus','cash_redeem') NOT NULL,
  `value_type` ENUM('percent','fixed') NOT NULL,
  `value` DECIMAL(20,2) NOT NULL,
  `max_discount` DECIMAL(20,2) DEFAULT NULL,
  `min_vip` TINYINT UNSIGNED DEFAULT NULL,
  `max_vip` TINYINT UNSIGNED DEFAULT NULL,
  `max_uses` INT UNSIGNED DEFAULT 0,
  `max_per_user` INT UNSIGNED DEFAULT 1,
  `min_purchase` DECIMAL(20,2) DEFAULT 0,
  `applicable_products` JSON DEFAULT NULL,
  `wallet_target` VARCHAR(20) DEFAULT 'balance',
  `used_count` INT UNSIGNED DEFAULT 0,
  `expires_at` DATETIME DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_vouchers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `voucher_id` INT UNSIGNED NOT NULL,
  `discount_amount` DECIMAL(20,2) DEFAULT 0,
  `transaction_id` INT UNSIGNED DEFAULT NULL,
  `used_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`voucher_id`) REFERENCES `vouchers`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- DAILY BONUS SYSTEM
-- =============================================
CREATE TABLE IF NOT EXISTS `daily_checkins` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `day_number` TINYINT UNSIGNED NOT NULL,
  `reward_amount` DECIMAL(20,2) NOT NULL,
  `checkin_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_date` (`user_id`, `checkin_date`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spin_prizes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `probability` DECIMAL(5,2) NOT NULL,
  `color` VARCHAR(7) DEFAULT '#00D4FF',
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spin_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `prize_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(20,2) NOT NULL,
  `is_paid` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_quest_progress` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `quest_id` VARCHAR(50) NOT NULL,
  `is_claimed` TINYINT(1) DEFAULT 0,
  `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_quest` (`user_id`, `quest_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mystery_box_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `box_type` VARCHAR(20) NOT NULL,
  `reward_amount` DECIMAL(20,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coin_hunt_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `coins_collected` INT NOT NULL,
  `total_earned` DECIMAL(20,2) NOT NULL,
  `duration` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ACHIEVEMENTS
-- =============================================
CREATE TABLE IF NOT EXISTS `achievements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `icon` VARCHAR(50),
  `reward_amount` DECIMAL(20,2) DEFAULT 0,
  `criteria` JSON DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_achievements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `achievement_id` INT UNSIGNED NOT NULL,
  `unlocked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `claimed_at` TIMESTAMP DEFAULT NULL,
  UNIQUE KEY `unique_user_achievement` (`user_id`, `achievement_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`achievement_id`) REFERENCES `achievements`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- NOTIFICATIONS
-- =============================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(20) DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `is_broadcast` TINYINT(1) DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_read` (`user_id`, `is_read`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ACTIVITY FEED
-- =============================================
CREATE TABLE IF NOT EXISTS `activity_feed` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `type` VARCHAR(50) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(20,2) DEFAULT 0,
  `is_real` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- BANNERS & SETTINGS
-- =============================================
CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legal_pages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `title` VARCHAR(255) NOT NULL,
  `content` LONGTEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- LOGS
-- =============================================
CREATE TABLE IF NOT EXISTS `user_login_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `status` ENUM('success','failed','blocked') NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `session_token` VARCHAR(255) NOT NULL UNIQUE,
  `device_info` TEXT,
  `ip_address` VARCHAR(45),
  `is_active` TINYINT(1) DEFAULT 1,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT UNSIGNED NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- SEED DATA
-- =============================================

-- Default Admin
INSERT INTO `admin_users` (`username`, `email`, `password`, `role`) VALUES
('superadmin', 'admin@noxara.page', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');
-- Password: Admin@123456

-- VIP Levels
INSERT INTO `vip_levels` (`level`, `name`, `min_topup`, `min_withdraw`, `withdraw_fee_percent`, `badge_color`) VALUES
(0, 'Basic', 0, 100000, 10.00, '#A0AEC0'),
(1, 'Silver', 50000, 50000, 5.00, '#C0C0C0'),
(2, 'Gold', 150000, 30000, 3.00, '#FFD700'),
(3, 'Diamond', 1000000, 0, 0.00, '#00D4FF');

-- Product Categories
INSERT INTO `product_categories` (`name`, `slug`, `description`, `icon`, `sort_order`) VALUES
('Mining Pemula', 'stone', 'Paket mining untuk pemula', 'stone', 1),
('Mining Menengah', 'iron', 'Paket mining level menengah', 'iron', 2),
('Mining Premium', 'gold', 'Paket mining premium', 'gold', 3);

-- Products (15 Products)
INSERT INTO `products` (`category_id`, `name`, `slug`, `price`, `daily_profit`, `roi_percent`, `min_vip`) VALUES
(1, 'STONE I', 'stone-1', 50000, 2250, 35, 0),
(1, 'STONE II', 'stone-2', 150000, 7000, 40, 0),
(1, 'STONE III', 'stone-3', 300000, 14500, 45, 0),
(1, 'STONE IV', 'stone-4', 500000, 25000, 50, 0),
(1, 'STONE V', 'stone-5', 1000000, 53000, 59, 0),
(2, 'IRON I', 'iron-1', 2500000, 137500, 65, 0),
(2, 'IRON II', 'iron-2', 5000000, 283000, 70, 0),
(2, 'IRON III', 'iron-3', 10000000, 583000, 75, 0),
(2, 'IRON IV', 'iron-4', 20000000, 1200000, 80, 1),
(2, 'IRON V', 'iron-5', 35000000, 2158000, 85, 1),
(3, 'GOLD I', 'gold-1', 60000000, 3800000, 90, 2),
(3, 'GOLD II', 'gold-2', 120000000, 7800000, 95, 2),
(3, 'GOLD III', 'gold-3', 250000000, 16700000, 100, 2),
(3, 'GOLD IV', 'gold-4', 500000000, 35000000, 110, 3),
(3, 'GOLD V', 'gold-5', 1000000000, 73300000, 120, 3);

-- Spin Prizes
INSERT INTO `spin_prizes` (`name`, `amount`, `probability`, `color`, `sort_order`) VALUES
('Rp 100', 100, 35, '#A0AEC0', 1),
('Rp 200', 200, 25, '#C0C0C0', 2),
('Rp 300', 300, 18, '#00D4FF', 3),
('Rp 500', 500, 12, '#7B2FFF', 4),
('Rp 1.000', 1000, 7, '#FFD700', 5),
('Rp 2.000', 2000, 3, '#FF4D8D', 6);

-- Achievements
INSERT INTO `achievements` (`slug`, `name`, `description`, `reward_amount`, `sort_order`) VALUES
('first_login', 'Selamat Datang', 'Login pertama kali', 100, 1),
('first_purchase', 'Investor Pemula', 'Beli paket pertama', 500, 2),
('first_mining', 'Penambang Baru', 'Klaim mining pertama', 200, 3),
('streak_7', 'Rajin Hadir', 'Check-in 7 hari berturut', 1000, 4),
('streak_30', 'Super Loyal', 'Check-in 30 hari berturut', 2000, 5),
('mining_30', 'Master Miner', 'Mining 30 kali', 2000, 6),
('mining_streak_7', 'Mining Streak', 'Mining 7 hari berturut', 500, 7),
('first_topup', 'Top Up Pertama', 'Top up pertama kali', 500, 8),
('refer_1', 'Ajak Teman', 'Ajak 1 member aktif', 500, 9),
('refer_10', 'Networker', 'Ajak 10 member', 2000, 10),
('vip_1', 'VIP Silver', 'Mencapai VIP 1', 500, 11),
('vip_2', 'VIP Gold', 'Mencapai VIP 2', 1000, 12),
('vip_3', 'VIP Diamond', 'Mencapai VIP 3', 2000, 13);

-- Default Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'NOXARA'),
('site_tagline', 'Invest Smarter, Grow Faster'),
('whatsapp_number', '6281234567890'),
('telegram_link', 'https://t.me/noxara'),
('base_member_count', '284751'),
('base_total_withdraw', '15800000000'),
('base_total_topup', '28400000000'),
('maintenance_mode', '0');

-- Legal Pages
INSERT INTO `legal_pages` (`slug`, `title`, `content`) VALUES
('terms', 'Syarat & Ketentuan', '<h2>Syarat Umum Penggunaan NOXARA</h2><p>Dengan menggunakan platform ini, Anda menyetujui syarat dan ketentuan berikut...</p>'),
('privacy', 'Kebijakan Privasi', '<h2>Kebijakan Privasi NOXARA</h2><p>Kami menghargai privasi Anda...</p>'),
('faq', 'FAQ', '<h2>Pertanyaan yang Sering Diajukan</h2><p>Q: Berapa lama profit cair?<br>A: Profit otomatis cair setelah 2 jam mining.</p>');
