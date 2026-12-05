const COLORS = ['#b9adff', '#ffb3cb', '#ffc89e', '#8cf0c0', '#8fe3ff', '#fff08a'];
let lastBurst = 0;

function reducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Konfeti kecil tanpa dependensi. Berhenti sendiri dan dilewati bila pengguna memilih gerak dikurangi.
 */
export function celebrate(origin, { count = 28, spread = 1 } = {}) {
    const now = Date.now();
    if (reducedMotion() || now - lastBurst < 500) {
        return;
    }
    lastBurst = now;

    const rect = origin instanceof Element ? origin.getBoundingClientRect() : null;
    const x = rect ? rect.left + rect.width / 2 : window.innerWidth / 2;
    const y = rect ? rect.top + rect.height / 2 : window.innerHeight * 0.7;

    const canvas = document.createElement('canvas');
    const ratio = window.devicePixelRatio || 1;
    canvas.width = window.innerWidth * ratio;
    canvas.height = window.innerHeight * ratio;
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9999';
    document.body.appendChild(canvas);

    const context = canvas.getContext('2d');
    if (!context) {
        canvas.remove();
        return;
    }
    context.scale(ratio, ratio);

    const pieces = Array.from({ length: count }, () => {
        const angle = -Math.PI / 2 + (Math.random() - 0.5) * Math.PI * spread;
        const speed = 5 + Math.random() * 6;

        return {
            x, y,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            size: 5 + Math.random() * 5,
            rotation: Math.random() * Math.PI,
            spin: (Math.random() - 0.5) * 0.35,
            color: COLORS[Math.floor(Math.random() * COLORS.length)],
            round: Math.random() > 0.5,
        };
    });

    const start = performance.now();
    const duration = 1400;

    function frame(time) {
        const elapsed = time - start;
        context.clearRect(0, 0, window.innerWidth, window.innerHeight);

        for (const piece of pieces) {
            piece.vy += 0.28;
            piece.vx *= 0.99;
            piece.x += piece.vx;
            piece.y += piece.vy;
            piece.rotation += piece.spin;

            context.save();
            context.globalAlpha = Math.max(0, 1 - elapsed / duration);
            context.translate(piece.x, piece.y);
            context.rotate(piece.rotation);
            context.fillStyle = piece.color;
            if (piece.round) {
                context.beginPath();
                context.arc(0, 0, piece.size / 2, 0, Math.PI * 2);
                context.fill();
            } else {
                context.fillRect(-piece.size / 2, -piece.size / 4, piece.size, piece.size / 2);
            }
            context.restore();
        }

        if (elapsed < duration) {
            requestAnimationFrame(frame);
        } else {
            canvas.remove();
        }
    }

    requestAnimationFrame(frame);
}

function milestoneSeen(key) {
    try {
        return window.localStorage.getItem(`celebrated:${key}`) === '1';
    } catch {
        return false;
    }
}

function markMilestone(key) {
    try {
        window.localStorage.setItem(`celebrated:${key}`, '1');
    } catch {
        // penyimpanan tidak tersedia: konfeti boleh muncul lagi, tidak apa-apa
    }
}

export function initializeCelebrations() {
    // Centang kebiasaan: konfeti dari tombol yang ditekan.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.optimisticAction !== 'habit-checkin') {
            return;
        }
        celebrate(event.submitter instanceof Element ? event.submitter : form, { count: 22 });
    }, true);

    // Pencapaian (mis. streak 7/30/100 hari): sekali per pencapaian per browser.
    document.querySelectorAll('[data-celebrate-milestone]').forEach((element) => {
        const key = element.getAttribute('data-celebrate-milestone');
        if (!key || milestoneSeen(key)) {
            return;
        }
        markMilestone(key);
        celebrate(element, { count: 48, spread: 1.6 });
    });
}
