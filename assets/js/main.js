/**
 * NOXARA - Main JavaScript
 */

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    initTogglePassword();
    initSidebar();
    initFabSheet();
    initBalanceToggle();
    initCounters();
    initActivityFeed();
    initBannerSlider();
    initCountdowns();
});

// Toggle Password Visibility
function initTogglePassword() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            const eyeOpen = this.querySelector('.eye-open');
            const eyeClosed = this.querySelector('.eye-closed');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeOpen?.classList.add('hidden');
                eyeClosed?.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeOpen?.classList.remove('hidden');
                eyeClosed?.classList.add('hidden');
            }
        });
    });
}

// Sidebar
function initSidebar() {
    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeBtn = document.getElementById('sidebarClose');
    
    function openSidebar() {
        sidebar?.classList.add('active');
        overlay?.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
        sidebar?.classList.remove('active');
        overlay?.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    menuBtn?.addEventListener('click', openSidebar);
    overlay?.addEventListener('click', closeSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
}

// FAB Sheet
function initFabSheet() {
    const fabTrigger = document.getElementById('fabTrigger');
    const fabSheet = document.getElementById('fabSheet');
    const fabOverlay = document.getElementById('fabOverlay');
    
    function toggleFabSheet() {
        fabSheet?.classList.toggle('active');
        fabOverlay?.classList.toggle('active');
    }
    
    fabTrigger?.addEventListener('click', toggleFabSheet);
    fabOverlay?.addEventListener('click', toggleFabSheet);
}

// Balance Toggle (Show/Hide)
function initBalanceToggle() {
    const toggle = document.getElementById('balanceToggle');
    const amount = document.getElementById('balanceAmount');
    
    toggle?.addEventListener('click', function() {
        const visible = amount.querySelector('.amount-visible');
        const hidden = amount.querySelector('.amount-hidden');
        const eyeOpen = this.querySelector('.eye-open');
        const eyeClosed = this.querySelector('.eye-closed');
        
        visible.classList.toggle('hidden');
        hidden.classList.toggle('hidden');
        eyeOpen.classList.toggle('hidden');
        eyeClosed.classList.toggle('hidden');
    });
}


// Number Counter Animation
function initCounters() {
    const counters = document.querySelectorAll('.counter');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const counter = entry.target;
                const target = parseFloat(counter.dataset.target);
                animateCounter(counter, target);
                observer.unobserve(counter);
            }
        });
    }, { threshold: 0.5 });
    
    counters.forEach(counter => observer.observe(counter));
}

function animateCounter(element, target) {
    const duration = 2000;
    const start = 0;
    const startTime = performance.now();
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing
        const easeOutQuart = 1 - Math.pow(1 - progress, 4);
        const current = start + (target - start) * easeOutQuart;
        
        // Format based on content
        const text = element.textContent;
        if (text.includes('M')) {
            element.textContent = `Rp ${current.toFixed(1)}M+`;
        } else {
            element.textContent = `${Math.floor(current).toLocaleString('id-ID')}+`;
        }
        
        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }
    
    requestAnimationFrame(update);
}

// Activity Feed Rotation
function initActivityFeed() {
    const feed = document.getElementById('activityFeed');
    if (!feed) return;
    
    const items = feed.querySelectorAll('.activity-item');
    if (items.length <= 1) return;
    
    let currentIndex = 0;
    
    setInterval(() => {
        items[currentIndex].classList.remove('active');
        currentIndex = (currentIndex + 1) % items.length;
        items[currentIndex].classList.add('active');
        
        // Scroll to active
        items[currentIndex].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, 4500);
}

// Banner Slider
function initBannerSlider() {
    const slider = document.getElementById('bannerSlider');
    if (!slider) return;
    
    const slides = slider.querySelectorAll('.slider-slide');
    const dots = slider.querySelectorAll('.slider-dot');
    let currentSlide = 0;
    
    function goToSlide(index) {
        slides[currentSlide].classList.remove('active');
        dots[currentSlide].classList.remove('active');
        
        currentSlide = index;
        
        slides[currentSlide].classList.add('active');
        dots[currentSlide].classList.add('active');
    }
    
    // Auto advance
    setInterval(() => {
        goToSlide((currentSlide + 1) % slides.length);
    }, 5000);
    
    // Dot clicks
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => goToSlide(index));
    });
}

// Countdown Timers
function initCountdowns() {
    document.querySelectorAll('.countdown').forEach(el => {
        const endTime = new Date(el.dataset.end).getTime();
        
        function update() {
            const now = Date.now();
            const diff = endTime - now;
            
            if (diff <= 0) {
                el.textContent = 'Selesai!';
                el.classList.add('done');
                return;
            }
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const secs = Math.floor((diff % (1000 * 60)) / 1000);
            
            el.textContent = `${pad(hours)}:${pad(mins)}:${pad(secs)}`;
        }
        
        update();
        setInterval(update, 1000);
    });
}

function pad(num) {
    return num.toString().padStart(2, '0');
}

// Toast Notifications
function showToast(type, message, duration = 3000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${getToastIcon(type)}</span>
        <span class="toast-message">${message}</span>
    `;
    
    container.appendChild(toast);
    
    // Animate in
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Remove
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

function getToastIcon(type) {
    const icons = {
        success: '<svg width="20" height="20"><use href="' + APP.assetsUrl + '/img/icons/icons.svg#check-circle"></use></svg>',
        error: '<svg width="20" height="20"><use href="' + APP.assetsUrl + '/img/icons/icons.svg#alert-circle"></use></svg>',
        warning: '<svg width="20" height="20"><use href="' + APP.assetsUrl + '/img/icons/icons.svg#alert-triangle"></use></svg>',
        info: '<svg width="20" height="20"><use href="' + APP.assetsUrl + '/img/icons/icons.svg#info"></use></svg>'
    };
    return icons[type] || icons.info;
}

// Confetti Effect
function confetti() {
    const colors = ['#00D4FF', '#7B2FFF', '#FFD700', '#00E676', '#FF4D8D'];
    const container = document.body;
    
    for (let i = 0; i < 50; i++) {
        const confetto = document.createElement('div');
        confetto.className = 'confetto';
        confetto.style.cssText = `
            position: fixed;
            width: 10px;
            height: 10px;
            background: ${colors[Math.floor(Math.random() * colors.length)]};
            left: ${Math.random() * 100}vw;
            top: -10px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 9999;
            animation: confettiFall ${2 + Math.random() * 2}s linear forwards;
        `;
        container.appendChild(confetto);
        
        setTimeout(() => confetto.remove(), 4000);
    }
}

// Loading Overlay
function showLoading(text = 'Memproses...') {
    const overlay = document.getElementById('loadingOverlay');
    const textEl = overlay?.querySelector('.loader-text');
    if (textEl) textEl.textContent = text;
    overlay?.classList.remove('hidden');
}

function hideLoading() {
    document.getElementById('loadingOverlay')?.classList.add('hidden');
}

// Helper: API Fetch with CSRF
async function apiFetch(url, options = {}) {
    const defaults = {
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': APP.csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    const config = { ...defaults, ...options };
    if (options.headers) {
        config.headers = { ...defaults.headers, ...options.headers };
    }
    
    const response = await fetch(url, config);
    return response.json();
}

// Format Rupiah
function formatRupiah(num) {
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
