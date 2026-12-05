import { celebrate } from './celebrate.js';

const MESSAGES = {
    happy: () => 'Semua kebiasaan beres. Keren!',
    cheer: (done, total) => `Sudah ${done} dari ${total}, lanjut!`,
    idle: () => 'Mulai dari yang kecil!',
};

/**
 * Maskot di dashboard ikut bereaksi saat kebiasaan dicentang tanpa muat ulang halaman.
 * Membaca penghitung yang sudah diperbarui oleh aksi optimistis, jadi tidak bergantung pada kodenya.
 */
export function initializeMascot() {
    const hero = document.querySelector('[data-mascot]');
    const progress = document.querySelector('[data-habit-completion-progress]');
    const bubble = hero?.querySelector('[data-mascot-bubble]');
    const counter = progress?.querySelector('[data-habit-completion-count]');
    if (!hero || !progress || !bubble) {
        return;
    }

    const read = () => {
        const total = Number.parseInt(progress.dataset.total ?? '0', 10) || 0;
        const fromText = Number.parseInt(counter?.textContent ?? '', 10);
        const done = Number.isNaN(fromText) ? Number.parseInt(progress.dataset.completed ?? '0', 10) || 0 : fromText;

        return { total, done };
    };

    let previous = read();
    let queued = false;

    const sync = () => {
        queued = false;
        const { total, done } = read();
        if (total === previous.total && done === previous.done) {
            return;
        }
        previous = { total, done };

        const current = hero.dataset.mascotMood;
        if (total > 0 && done >= total) {
            if (current !== 'happy') {
                hero.dataset.mascotMood = 'happy';
                bubble.textContent = MESSAGES.happy();
                celebrate(hero.querySelector('.concept-hero-mascot'), { count: 56, spread: 1.6 });
            }
        } else if (done > 0 && current !== 'sleepy' && current !== 'worried') {
            hero.dataset.mascotMood = 'cheer';
            bubble.textContent = MESSAGES.cheer(done, total);
        } else if (current === 'happy' || current === 'cheer') {
            hero.dataset.mascotMood = 'idle';
            bubble.textContent = MESSAGES.idle();
        }
    };

    new MutationObserver(() => {
        if (!queued) {
            queued = true;
            requestAnimationFrame(sync);
        }
    }).observe(progress, { subtree: true, childList: true, characterData: true, attributes: true });
}
