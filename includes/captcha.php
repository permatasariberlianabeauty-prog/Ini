<?php
/**
 * NOXARA - Slider Captcha Functions
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

/**
 * Generate captcha token
 */
function captcha_generate(): array {
    // Generate random target position (20-80% of track width)
    $targetX = rand(80, 280); // Assuming 300px track width with 20px margins
    $tolerance = 8;
    
    $token = bin2hex(random_bytes(32));
    $expires = time() + 300; // 5 minutes
    
    $_SESSION['captcha'] = [
        'token' => $token,
        'target_x' => $targetX,
        'tolerance' => $tolerance,
        'expires' => $expires,
        'created' => time()
    ];
    
    return [
        'token' => $token,
        'target_x' => $targetX,
        'tolerance' => $tolerance
    ];
}

/**
 * Verify captcha
 */
function captcha_verify(string $token, int $positionX, int $duration): array {
    if (!isset($_SESSION['captcha'])) {
        return ['valid' => false, 'message' => 'Captcha tidak ditemukan'];
    }
    
    $captcha = $_SESSION['captcha'];
    
    // Check token
    if (!hash_equals($captcha['token'], $token)) {
        return ['valid' => false, 'message' => 'Token tidak valid'];
    }
    
    // Check expired
    if (time() > $captcha['expires']) {
        unset($_SESSION['captcha']);
        return ['valid' => false, 'message' => 'Captcha kadaluarsa'];
    }
    
    // Check position
    $diff = abs($positionX - $captcha['target_x']);
    if ($diff > $captcha['tolerance']) {
        return ['valid' => false, 'message' => 'Posisi tidak tepat'];
    }
    
    // Check duration (min 300ms to prevent bots)
    if ($duration < 300) {
        return ['valid' => false, 'message' => 'Terlalu cepat'];
    }
    
    // Clear captcha after use
    unset($_SESSION['captcha']);
    
    return ['valid' => true, 'message' => 'Verifikasi berhasil'];
}

/**
 * Check if captcha is required
 */
function captcha_required(): bool {
    return true; // Always required for auth pages
}

/**
 * Render captcha HTML
 */
function captcha_render(): string {
    $data = captcha_generate();
    
    return '
    <div class="slider-captcha" id="sliderCaptcha" data-token="' . e($data['token']) . '" data-target="' . $data['target_x'] . '">
        <div class="captcha-header">
            <span class="captcha-icon">' . icon('shield', '', 20) . '</span>
            <span>Geser untuk verifikasi</span>
        </div>
        <div class="captcha-track">
            <div class="captcha-puzzle" style="left: ' . $data['target_x'] . 'px;"></div>
            <div class="captcha-slider">
                <div class="slider-thumb" id="sliderThumb">
                    ' . icon('arrow-right', '', 16) . '
                </div>
            </div>
        </div>
        <input type="hidden" name="captcha_token" value="' . e($data['token']) . '">
        <input type="hidden" name="captcha_position" id="captchaPosition" value="0">
        <input type="hidden" name="captcha_duration" id="captchaDuration" value="0">
    </div>';
}
