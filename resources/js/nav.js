import { initializeCelebrations } from './celebrate.js';
import { initializeIconPreview } from './item-icon-preview.js';
import { initializeMascot } from './mascot.js';

export function initializeNavigation() {
    initializeCelebrations();
    initializeMascot();
    initializeIconPreview();
    initializeDashboardSectionPersistence();

    window.addEventListener('pageshow', () => {
        document.documentElement.removeAttribute('data-navigation-pending');
        delete document.documentElement.dataset.navigationSkeleton;
    });

    document.querySelectorAll('[data-subnav]').forEach((nav) => {
        const track = nav.querySelector('.user-subnav-track');
        const activeLink = nav.querySelector('[data-subnav-active]');
        if (!(track instanceof HTMLElement) || !(activeLink instanceof HTMLElement) || track.scrollWidth <= track.clientWidth) {
            return;
        }

        const trackRect = track.getBoundingClientRect();
        const linkRect = activeLink.getBoundingClientRect();
        const left = track.scrollLeft + linkRect.left - trackRect.left - (track.clientWidth - linkRect.width) / 2;
        const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

        track.scrollTo({ left, behavior });
    });

}

function initializeDashboardSectionPersistence() {
    const root = document.querySelector('[data-dashboard-persist-root]');
    if (!(root instanceof HTMLElement)) {
        return;
    }

    root.querySelectorAll('details[data-dashboard-persist]').forEach((section) => {
        if (!(section instanceof HTMLDetailsElement)) {
            return;
        }

        const sectionName = section.dataset.dashboardPersist;
        const userKey = root.dataset.dashboardPersistRoot;
        if (!sectionName || !userKey) {
            return;
        }

        const storageKey = `${userKey}:${sectionName}`;
        try {
            const savedState = window.localStorage.getItem(storageKey);
            if (savedState === 'open' || savedState === 'closed') {
                section.open = savedState === 'open';
            }
        } catch (error) {
            console.error('Unable to restore dashboard section state.', error);
        }

        section.addEventListener('toggle', () => {
            try {
                window.localStorage.setItem(storageKey, section.open ? 'open' : 'closed');
            } catch (error) {
                console.error('Unable to save dashboard section state.', error);
            }
        });
    });
}

const navigationSkeletonType = (url) => {
    const path = url.pathname.toLowerCase();

    if (/\/tasks?(\/|$)/.test(path)) {
        return 'tasks';
    }
    if (/\/habits?(\/|$)/.test(path)) {
        return 'habits';
    }
    if (/\/(money|transactions|budgets|loans|obligations|reports)(\/|$)/.test(path)) {
        return 'money';
    }
    if (/\/search(\/|$)/.test(path)) {
        return 'search';
    }
    if (/\/(dashboard|home)(\/|$)/.test(path)) {
        return 'dashboard';
    }

    return 'generic';
};

export function showNavigationPending(url) {
    if (!document.body.classList.contains('user-app')) {
        return;
    }

    window.setTimeout(() => {
        const root = document.documentElement;
        root.dataset.navigationSkeleton = navigationSkeletonType(url);
        root.setAttribute('data-navigation-pending', '');
    }, 80);
}

export function handleNavigationClick(event) {
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (
        !link
        || event.defaultPrevented
        || event.button !== 0
        || event.metaKey
        || event.ctrlKey
        || event.shiftKey
        || event.altKey
        || link.target
        || link.hasAttribute('download')
    ) {
        return;
    }

    const url = new URL(link.href, window.location.href);
    if (
        url.origin !== window.location.origin
        || (url.pathname === window.location.pathname && url.search === window.location.search)
    ) {
        return;
    }

    showNavigationPending(url);
}
