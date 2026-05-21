# NOXARA - Digital Mining Investment Platform

> Invest Smarter, Grow Faster

Platform investasi mining digital mobile-first untuk pengguna Indonesia.

## Tech Stack

- **Backend**: PHP 8.2 native (no framework)
- **Database**: MySQL/MariaDB with MySQLi prepared statements
- **Frontend**: HTML5 + CSS3 + JavaScript (vanilla)
- **PWA**: Service Worker + Web Manifest

## Features

### Core Features
- User authentication with slider captcha
- Dual balance system (main + bonus)
- 2-hour mining countdown system
- QRIS payment via Cashify
- 4-level VIP system
- 3-level referral commission

### Bonus & Rewards
- Daily check-in (7-day streak)
- Spin wheel
- Daily quests
- Mystery box
- Coin hunt game
- Achievement badges
- Leaderboard

### Admin Panel
- Member management
- Product management
- Withdrawal approval
- Voucher system
- Reports & analytics

## Installation

### Requirements
- PHP 8.2+
- MySQL 5.7+ / MariaDB 10.3+
- Nginx or Apache

### Steps

1. **Upload files** to your web root
2. **Create database** and import `database/dashboard.sql`
3. **Configure** `config/config.php`:
   ```php
   define('DB_PASS', 'your_password');
   define('SETUP_TOKEN', 'random_secure_token');
   ```
4. **Set permissions**:
   ```bash
   chmod 755 uploads/ logs/ backups/
   ```
5. **Setup cron jobs** (see below)
6. **Access admin** at `/admin/login.php`
   - Username: `superadmin`
   - Password: `Admin@123456`

### Cron Jobs

```bash
# Mining finalize (every minute)
* * * * * php /path/to/cron/mining_finalize.php

# Daily reset (00:01)
1 0 * * * php /path/to/cron/daily_reset.php

# Topup check (every 5 minutes)
*/5 * * * * php /path/to/cron/topup_check.php

# Activity feed (every hour)
0 * * * * php /path/to/cron/activity_feed_seed.php
```

## Configuration

### Cashify QRIS
Already configured with production credentials in `config/config.php`.

### VIP Levels

| Level | Min Topup | Min WD | Fee |
|-------|-----------|--------|-----|
| VIP 0 | Auto | Rp 100rb | 10% |
| VIP 1 | Rp 50rb | Rp 50rb | 5% |
| VIP 2 | Rp 150rb | Rp 30rb | 3% |
| VIP 3 | Rp 1jt | No min | 0% |

### Referral Rates
- L1: 3%
- L2: 1.5%
- L3: 0.75%

## Security Notes

- CSRF protection on all forms
- bcrypt password hashing
- Rate limiting on login
- Slider captcha on auth pages
- Session security (httponly, samesite)

## License

Proprietary - All rights reserved.

## Support

Contact: support@noxara.page
