const COLORS = ['#f25c86', '#ff8a4c', '#1fb06b', '#2ea6f2', '#ffb92e', '#8a7ee6'];

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Semburan partikel kecil berwarna dari tengah elemen. */
export function burst(element, count = 8) {
    if (!element || prefersReducedMotion()) {
        return;
    }

    const wrap = document.createElement('span');
    wrap.className = 'burst';
    wrap.setAttribute('aria-hidden', 'true');

    for (let index = 0; index < count; index += 1) {
        const dot = document.createElement('i');
        const angle = (Math.PI * 2 * index) / count + Math.random() * 0.5;
        const distance = 28 + Math.random() * 24;

        dot.style.setProperty('--dx', `${Math.cos(angle) * distance}px`);
        dot.style.setProperty('--dy', `${Math.sin(angle) * distance}px`);
        dot.style.setProperty('--c', COLORS[index % COLORS.length]);
        wrap.append(dot);
    }

    element.append(wrap);
    window.setTimeout(() => wrap.remove(), 800);
}

const isVisible = (field) => !field.closest('[hidden]');

/** Kelompokkan isian wajib; radio dengan nama sama dihitung satu. */
const requiredGroups = (form) => {
    const groups = new Map();

    form.querySelectorAll('input[required], select[required], textarea[required]').forEach((field) => {
        if (field.disabled || field.type === 'hidden' || !isVisible(field)) {
            return;
        }

        const key = field.type === 'radio' ? `radio:${field.name}` : field;
        groups.set(key, [...(groups.get(key) ?? []), field]);
    });

    return [...groups.values()];
};

const isFilled = (fields) => {
    const [first] = fields;

    if (first.type === 'radio' || first.type === 'checkbox') {
        return fields.some((field) => field.checked);
    }

    return first.value.trim() !== '' && first.validity.valid;
};

const progressLabel = (remaining, filled) => {
    if (remaining === 0) {
        return 'Siap disimpan! ✨';
    }

    if (filled === 0) {
        return 'Yuk mulai isi! ✏️';
    }

    return remaining === 1 ? 'Dikit lagi, tinggal 1! 💪' : `Bagus, tinggal ${remaining} lagi 🌱`;
};

const mascotIcon = () => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');

    svg.setAttribute('class', 'form-progress-mascot concept-icon');
    svg.setAttribute('viewBox', '0 0 110 100');
    svg.setAttribute('aria-hidden', 'true');
    use.setAttribute('href', '#mascot');
    svg.append(use);

    return svg;
};

function initializeFormProgress() {
    document.querySelectorAll('form[data-dirty-guard]').forEach((form) => {
        if (!form.querySelector('.form-dock') || requiredGroups(form).length === 0) {
            return;
        }

        const meter = document.createElement('div');
        meter.className = 'form-progress';
        meter.setAttribute('aria-hidden', 'true');

        const label = document.createElement('span');
        label.className = 'form-progress-label';
        const track = document.createElement('span');
        track.className = 'form-progress-track';
        const bar = document.createElement('span');
        bar.className = 'form-progress-bar';
        track.append(bar);
        meter.append(mascotIcon(), label, track);

        const firstVisibleChild = Array.from(form.children).find(
            (child) => !(child instanceof HTMLInputElement && child.type === 'hidden'),
        );
        form.insertBefore(meter, firstVisibleChild ?? null);

        let wasComplete = null;

        const update = () => {
            const groups = requiredGroups(form);
            const filled = groups.filter(isFilled).length;
            const remaining = groups.length - filled;
            const percent = groups.length === 0 ? 100 : Math.round((filled / groups.length) * 100);
            const complete = remaining === 0;

            label.textContent = progressLabel(remaining, filled);
            bar.style.setProperty('--p', `${percent}%`);
            meter.classList.toggle('is-complete', complete);

            if (complete && wasComplete === false) {
                burst(meter, 10);
                celebrate(meter);
            }

            wasComplete = complete;
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    });
}

function initializeCharacterCounterStates() {
    const apply = (counter) => {
        const field = document.getElementById(counter.dataset.characterCountFor);

        if (!field || !field.maxLength || field.maxLength < 0) {
            return;
        }

        const ratio = field.value.length / field.maxLength;
        counter.dataset.state = ratio >= 1 ? 'full' : ratio >= 0.85 ? 'near' : 'ok';
    };

    document.querySelectorAll('[data-character-count-for]').forEach((counter) => {
        if (counter instanceof HTMLParagraphElement) {
            apply(counter);
        }
    });

    document.addEventListener('input', (event) => {
        const field = event.target;

        if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) || !field.id) {
            return;
        }

        document.querySelectorAll(`p[data-character-count-for="${field.id}"]`).forEach(apply);
    });
}

/** Konfeti jatuh dari titik tengah elemen (atau titik tengah layar). */
export function celebrate(element) {
    if (prefersReducedMotion()) {
        return;
    }

    const rect = element?.getBoundingClientRect();
    const wrap = document.createElement('div');
    wrap.className = 'confetti';
    wrap.setAttribute('aria-hidden', 'true');
    wrap.style.left = `${rect ? rect.left + rect.width / 2 : window.innerWidth / 2}px`;
    wrap.style.top = `${rect ? rect.top + rect.height / 2 : window.innerHeight / 3}px`;

    for (let index = 0; index < 28; index += 1) {
        const piece = document.createElement('i');
        const spread = (Math.random() - 0.5) * 2;

        piece.style.setProperty('--x', `${spread * 150}px`);
        piece.style.setProperty('--y', `${-60 + Math.random() * 190}px`);
        piece.style.setProperty('--r', `${Math.round((Math.random() - 0.5) * 720)}deg`);
        piece.style.setProperty('--c', COLORS[index % COLORS.length]);
        piece.style.animationDelay = `${Math.round(Math.random() * 120)}ms`;
        wrap.append(piece);
    }

    document.body.append(wrap);
    window.setTimeout(() => wrap.remove(), 1700);
}

function initializeReveal() {
    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        return;
    }

    const targets = document.querySelectorAll(
        '.user-main .habit-card, .user-main .money-summary-card, .user-main .stat-card, .user-main ul > li.surface-card, .user-main section.surface-card, .user-main .concept-card',
    );
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('rv-in');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.05 },
    );

    targets.forEach((target, index) => {
        target.classList.add('rv');
        target.style.setProperty('--rv-d', `${Math.min(index % 6, 5) * 60}ms`);
        observer.observe(target);
    });
}

function initializeRipple() {
    document.addEventListener('pointerdown', (event) => {
        const button = event.target instanceof Element ? event.target.closest('.button') : null;

        if (!button || prefersReducedMotion()) {
            return;
        }

        const rect = button.getBoundingClientRect();
        const ripple = document.createElement('span');
        ripple.className = 'ripple';
        ripple.style.left = `${event.clientX - rect.left}px`;
        ripple.style.top = `${event.clientY - rect.top}px`;
        button.append(ripple);
        window.setTimeout(() => ripple.remove(), 650);
    });
}

function initializeCelebrations() {
    // Toast sukses yang tampil (mis. setelah simpan) disambut konfeti.
    window.setTimeout(() => {
        const toast = document.querySelector('[data-toast][data-toast-type="success"]:not([hidden])');

        if (toast) {
            celebrate(toast);
        }
    }, 450);

    // Selesaikan tugas / catat kebiasaan: konfeti dari tombolnya.
    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;

            if (form instanceof HTMLFormElement && ['complete-task', 'habit-checkin'].includes(form.dataset.optimisticAction ?? '')) {
                celebrate(event.submitter ?? form);
            }
        },
        true,
    );
}

export function initializeDelight() {
    initializeReveal();
    initializeRipple();
    initializeCelebrations();
    initializeFormProgress();
    initializeCharacterCounterStates();

    // Pilihan chip, hari, dan kartu: semburan kecil saat dipilih.
    document.addEventListener('change', (event) => {
        const input = event.target;

        if (input instanceof HTMLInputElement && input.checked && input.matches('.chip input, .day-pill input, .choice-card input')) {
            burst(input.closest('label'), 7);
        }
    });

    // Isian yang belum benar bergoyang pelan supaya mudah ketahuan.
    document.addEventListener(
        'invalid',
        (event) => {
            const field = event.target;

            if (!(field instanceof HTMLElement) || prefersReducedMotion()) {
                return;
            }

            field.classList.remove('is-shaking');
            void field.offsetWidth;
            field.classList.add('is-shaking');
            field.addEventListener('animationend', () => field.classList.remove('is-shaking'), { once: true });
        },
        true,
    );
}
