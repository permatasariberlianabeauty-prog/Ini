/**
 * NOXARA - Slider Captcha
 */

document.addEventListener('DOMContentLoaded', function() {
    const captcha = document.getElementById('sliderCaptcha');
    if (!captcha) return;
    
    const thumb = document.getElementById('sliderThumb');
    const positionInput = document.getElementById('captchaPosition');
    const durationInput = document.getElementById('captchaDuration');
    const track = captcha.querySelector('.captcha-track');
    const targetX = parseInt(captcha.dataset.target);
    
    let isDragging = false;
    let startX = 0;
    let currentX = 0;
    let startTime = 0;
    
    const trackWidth = track.offsetWidth - thumb.offsetWidth;
    
    function getX(e) {
        return e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
    }
    
    function startDrag(e) {
        isDragging = true;
        startX = getX(e) - currentX;
        startTime = Date.now();
        thumb.classList.add('dragging');
    }
    
    function onDrag(e) {
        if (!isDragging) return;
        e.preventDefault();
        
        let x = getX(e) - startX;
        x = Math.max(0, Math.min(x, trackWidth));
        currentX = x;
        
        thumb.style.transform = `translateX(${x}px)`;
    }
    
    function endDrag() {
        if (!isDragging) return;
        isDragging = false;
        thumb.classList.remove('dragging');
        
        const duration = Date.now() - startTime;
        positionInput.value = currentX;
        durationInput.value = duration;
        
        // Visual feedback
        const tolerance = 8;
        const diff = Math.abs(currentX - targetX);
        
        if (diff <= tolerance && duration >= 300) {
            captcha.classList.add('success');
            thumb.innerHTML = '<svg width="16" height="16"><use href="' + APP.assetsUrl + '/img/icons/icons.svg#check"></use></svg>';
        } else {
            captcha.classList.add('error');
            setTimeout(() => {
                captcha.classList.remove('error');
                resetSlider();
            }, 500);
        }
    }
    
    function resetSlider() {
        currentX = 0;
        thumb.style.transform = 'translateX(0)';
        thumb.innerHTML = '<svg width="16" height="16"><use href="' + APP.assetsUrl + '/img/icons/icons.svg#arrow-right"></use></svg>';
        positionInput.value = 0;
        durationInput.value = 0;
    }
    
    // Mouse events
    thumb.addEventListener('mousedown', startDrag);
    document.addEventListener('mousemove', onDrag);
    document.addEventListener('mouseup', endDrag);
    
    // Touch events
    thumb.addEventListener('touchstart', startDrag, { passive: false });
    document.addEventListener('touchmove', onDrag, { passive: false });
    document.addEventListener('touchend', endDrag);
});
