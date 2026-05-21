<?php
/**
 * NOXARA - Constants
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

// Transaction Types
define('TX_TOPUP', 'topup');
define('TX_WITHDRAW', 'withdraw');
define('TX_PURCHASE', 'purchase');
define('TX_MINING_PROFIT', 'mining_profit');
define('TX_REFERRAL_COMMISSION', 'referral_commission');
define('TX_BONUS_REGISTRATION', 'bonus_registration');
define('TX_BONUS_DAILY', 'bonus_daily');
define('TX_BONUS_VOUCHER', 'bonus_voucher');
define('TX_REFUND', 'refund');
define('TX_ADMIN_ADJUSTMENT', 'admin_adjustment');
define('TX_MODAL_RETURN', 'modal_return');

// Wallet Types
define('WALLET_BALANCE', 'balance');
define('WALLET_BONUS', 'bonus_balance');
define('WALLET_HOLD', 'hold_balance');

// Status Constants
define('STATUS_PENDING', 'pending');
define('STATUS_PROCESSING', 'processing');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');
define('STATUS_COMPLETED', 'completed');
define('STATUS_CANCELLED', 'cancelled');
define('STATUS_EXPIRED', 'expired');
define('STATUS_PAID', 'paid');
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');

// Mining States
define('MINING_IDLE', 'idle');
define('MINING_ACTIVE', 'mining');
define('MINING_DONE', 'done');
define('MINING_MISSED', 'missed');

// Voucher Types
define('VOUCHER_PRODUCT_DISCOUNT', 'product_discount');
define('VOUCHER_TOPUP_BONUS', 'topup_bonus');
define('VOUCHER_CASH_REDEEM', 'cash_redeem');


// Value Types
define('VALUE_PERCENT', 'percent');
define('VALUE_FIXED', 'fixed');

// Notification Types
define('NOTIF_INFO', 'info');
define('NOTIF_SUCCESS', 'success');
define('NOTIF_WARNING', 'warning');
define('NOTIF_ERROR', 'error');
define('NOTIF_SYSTEM', 'system');

// Activity Types
define('ACTIVITY_TOPUP', 'topup');
define('ACTIVITY_WITHDRAW', 'withdraw');
define('ACTIVITY_MINING', 'mining');
define('ACTIVITY_PURCHASE', 'purchase');
define('ACTIVITY_VIP_UPGRADE', 'vip_upgrade');
define('ACTIVITY_REFERRAL', 'referral');

// Product Categories
define('CAT_STONE', 'stone');
define('CAT_IRON', 'iron');
define('CAT_GOLD', 'gold');

// Admin Roles
define('ROLE_SUPERADMIN', 'superadmin');
define('ROLE_ADMIN', 'admin');
define('ROLE_CS', 'cs');
define('ROLE_FINANCE', 'finance');

// Theme Options
define('THEME_DARK', 'dark');
define('THEME_LIGHT', 'light');
define('THEME_AUTO', 'auto');

// Date Formats
define('DATE_FORMAT_DB', 'Y-m-d H:i:s');
define('DATE_FORMAT_ID', 'd/m/Y H:i');
define('DATE_FORMAT_SHORT', 'd M Y');

// Pagination
define('DEFAULT_PER_PAGE', 10);
define('MAX_PER_PAGE', 100);
