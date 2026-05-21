<?php
/**
 * NOXARA - Logout
 */

require_once __DIR__ . '/../config/bootstrap.php';

logout();

flash_set('success', 'Anda telah berhasil logout');
redirect(url('auth/login.php'));
