import { showSuccessToast } from './toast';

const DATABASE_NAME = 'jadwal-offline-outbox';
const DATABASE_VERSION = 2;
const STORE_NAME = 'outbox';
const HABIT_STORE_NAME = 'habits';

let databasePromise = null;
let syncPromise = null;
let syncing = false;

const userId = () => document.body.dataset.userId;

const openDatabase = () => {
    if (!('indexedDB' in window)) {
        return Promise.reject(new Error('Peramban ini tidak mendukung penyimpanan offline.'));
    }

    if (!databasePromise) {
        databasePromise = new Promise((resolve, reject) => {
            const request = indexedDB.open(DATABASE_NAME, DATABASE_VERSION);
            request.onupgradeneeded = () => {
                if (!request.result.objectStoreNames.contains(STORE_NAME)) {
                    request.result.createObjectStore(STORE_NAME, { keyPath: 'id' });
                }
                if (!request.result.objectStoreNames.contains(HABIT_STORE_NAME)) {
                    request.result.createObjectStore(HABIT_STORE_NAME, { keyPath: 'key' });
                }
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error ?? new Error('Basis data offline gagal dibuka.'));
        });
    }

    return databasePromise;
};

const getRecords = async () => {
    const database = await openDatabase();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(STORE_NAME, 'readonly');
        const request = transaction.objectStore(STORE_NAME).getAll();
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error ?? new Error('Antrean offline gagal dibaca.'));
    });
};

const saveRecord = async (record) => {
    const database = await openDatabase();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(STORE_NAME, 'readwrite');
        transaction.objectStore(STORE_NAME).put(record);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error ?? new Error('Perubahan antrean offline gagal disimpan.'));
        transaction.onabort = () => reject(transaction.error ?? new Error('Perubahan antrean offline dibatalkan.'));
    });
};

const deleteRecord = async (id) => {
    const database = await openDatabase();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(STORE_NAME, 'readwrite');
        transaction.objectStore(STORE_NAME).delete(id);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error ?? new Error('Perubahan tersinkron gagal dibersihkan.'));
    });
};

const getHabitSnapshots = async (targetUserId = userId()) => {
    const database = await openDatabase();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(HABIT_STORE_NAME, 'readonly');
        const request = transaction.objectStore(HABIT_STORE_NAME).getAll();
        request.onsuccess = () => resolve(request.result.filter((item) => item.userId === targetUserId));
        request.onerror = () => reject(request.error ?? new Error('Daftar kebiasaan offline gagal dibaca.'));
    });
};

const saveHabitSnapshot = async (snapshot) => {
    const database = await openDatabase();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(HABIT_STORE_NAME, 'readwrite');
        transaction.objectStore(HABIT_STORE_NAME).put(snapshot);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error ?? new Error('Daftar kebiasaan offline gagal disimpan.'));
    });
};

const deleteHabitSnapshot = async (key) => {
    const database = await openDatabase();

    return new Promise((resolve, reject) => {
        const transaction = database.transaction(HABIT_STORE_NAME, 'readwrite');
        transaction.objectStore(HABIT_STORE_NAME).delete(key);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error ?? new Error('Kebiasaan offline gagal diperbarui.'));
    });
};

const newUuid = () => {
    if (typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
};

const currentUserRecords = async () => {
    const activeUserId = userId();
    if (!activeUserId) {
        throw new Error('Antrean offline tidak bisa dikaitkan dengan akun yang sedang masuk.');
    }

    return (await getRecords())
        .filter((record) => record.userId === activeUserId)
        .sort((left, right) => left.createdAt - right.createdAt);
};

const updateNetworkBanner = async () => {
    const banner = document.querySelector('[data-network-banner]');
    const message = banner?.querySelector('[data-network-message]');
    const retry = banner?.querySelector('[data-outbox-retry]');
    const review = banner?.querySelector('[data-outbox-conflict-review]');
    const discard = banner?.querySelector('[data-outbox-conflict-discard]');
    if (!(banner instanceof HTMLElement) || !(message instanceof HTMLElement)) {
        return;
    }

    const records = await currentUserRecords();
    const failedCount = records.filter((record) => record.state === 'failed').length;
    const conflicts = records.filter((record) => record.state === 'conflict');
    const conflictCount = conflicts.length;
    const pendingCount = records.filter((record) => record.state === 'pending').length;
    const offline = !navigator.onLine;

    banner.hidden = !offline && records.length === 0;
    retry?.toggleAttribute('hidden', offline || failedCount === 0);
    discard?.toggleAttribute('hidden', offline || conflictCount === 0);
    const conflictUrl = conflicts.length ? conflictReviewUrl(conflicts[0]) : null;
    if (review instanceof HTMLAnchorElement) {
        review.hidden = offline || conflictUrl === null;
        if (conflictUrl) {
            review.href = conflictUrl;
            review.textContent = `Tinjau “${conflicts[0].title}”`;
        }
    }
    if (offline) {
        message.textContent = records.length
            ? `Offline · ${records.length} perubahan menunggu sinkronisasi.`
            : document.body.dataset.offlineMessage;
    } else if (syncing) {
        message.textContent = `Menyinkronkan ${pendingCount} perubahan...`;
    } else if (conflictCount > 0) {
        message.textContent = `${conflictCount} perubahan konflik. Tinjau data terbaru sebelum mengirim ulang; salinan offline tetap tersimpan.`;
    } else if (failedCount > 0) {
        message.textContent = `Gagal · ${failedCount} perubahan belum tersinkron. Data tetap tersimpan di perangkat.`;
    } else if (records.length > 0) {
        message.textContent = `Online · ${records.length} perubahan menunggu sinkronisasi.`;
    }
};

const conflictReviewUrl = (record) => {
    let url;
    try {
        url = new URL(record.url, window.location.origin);
    } catch (error) {
        console.error('Offline conflict has an invalid review URL.', error);
        return null;
    }
    if (url.origin !== window.location.origin) {
        return null;
    }

    if (/^\/dashboard\/tasks\/\d+$/.test(url.pathname)
        || /^\/dashboard\/money\/transactions\/\d+$/.test(url.pathname)) {
        return `${url.pathname}/edit`;
    }

    return null;
};

const notifyStateChanged = () => {
    window.dispatchEvent(new CustomEvent('offline-outbox-changed'));
    void updateNetworkBanner().catch((error) => {
        console.error('Offline sync status could not be displayed.', error);
    });
};

export async function queueOfflineForm(form, submitter = null) {
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-offline-queue')) {
        throw new TypeError('Only explicitly enabled forms can be queued offline.');
    }

    const activeUserId = userId();
    if (!activeUserId) {
        throw new Error('Akun tidak ditemukan; perubahan tidak disimpan.');
    }

    const url = new URL(form.action, window.location.href);
    if (url.origin !== window.location.origin || !url.pathname.startsWith('/dashboard/')) {
        throw new Error('Form ini tidak diizinkan masuk ke antrean offline.');
    }

    const id = newUuid();
    const values = [];
    for (const [name, value] of new FormData(form)) {
        if (value instanceof File) {
            throw new Error('Lampiran tidak dapat disimpan saat offline. Sambungkan ke internet lalu coba lagi.');
        }
        if (name !== '_token' && name !== 'client_uuid') {
            values.push([name, value]);
        }
    }
    if (submitter instanceof HTMLButtonElement && submitter.name) {
        values.push([submitter.name, submitter.value]);
    }

    if (url.pathname === '/dashboard/tasks' || url.pathname === '/dashboard/money/transactions') {
        values.push(['client_uuid', id]);
    }

    const taskMatch = /^\/dashboard\/tasks\/(\d+)$/.exec(url.pathname);
    const transactionMatch = /^\/dashboard\/money\/transactions\/(\d+)$/.exec(url.pathname);
    const title = values.find(([name]) => name === 'title')?.[1]
        ?? form.dataset.offlineQueueLabel
        ?? (taskMatch ? `Tugas #${taskMatch[1]}` : null)
        ?? (transactionMatch ? `Transaksi #${transactionMatch[1]}` : 'Perubahan');
    const record = {
        id,
        userId: activeUserId,
        url: `${url.pathname}${url.search}`,
        method: 'POST',
        fields: values,
        title,
        state: 'pending',
        createdAt: Date.now(),
    };

    await saveRecord(record);
    const habitId = url.pathname.match(/^\/dashboard\/habits\/(\d+)\/check-in$/)?.[1];
    if (habitId) {
        await deleteHabitSnapshot(`${activeUserId}:${habitId}`).catch((error) => {
            console.error('Queued habit could not be removed from the offline snapshot.', error);
        });
    }
    notifyStateChanged();
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.ready
            .then((registration) => {
                if (registration.sync && typeof registration.sync.register === 'function') {
                    return registration.sync.register('jadwal-offline-outbox');
                }
                return undefined;
            })
            .catch((error) => console.error('Background sync registration failed.', error));
    }

    return record;
}

const requestFreshToken = async () => {
    const tokenUrl = document.body.dataset.syncTokenUrl;
    if (!tokenUrl) {
        throw new Error('Alamat penyegaran token tidak tersedia.');
    }

    const response = await fetch(tokenUrl, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });
    if (!response.ok || response.redirected) {
        throw new Error('Sesi perlu diperbarui sebelum perubahan dapat disinkronkan.');
    }

    const result = await response.json();
    if (typeof result.token !== 'string' || result.token.length === 0) {
        throw new Error('Token keamanan tidak berhasil diperbarui.');
    }

    const meta = document.querySelector('meta[name="csrf-token"]');
    if (!(meta instanceof HTMLMetaElement)) {
        throw new Error('Penanda keamanan halaman tidak tersedia.');
    }
    meta.content = result.token;

    return result.token;
};

const sendRecord = async (record, token) => {
    const url = new URL(record.url, window.location.href);
    if (url.origin !== window.location.origin || !url.pathname.startsWith('/dashboard/')) {
        throw new Error('Alamat sinkronisasi tidak valid.');
    }

    const body = new FormData();
    record.fields.forEach(([name, value]) => body.append(name, value));
    body.append('_token', token);

    const response = await fetch(url, {
        method: record.method,
        body,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
            'X-Client-UUID': record.id,
        },
        redirect: 'follow',
    });
    const finalUrl = new URL(response.url, window.location.href);
    if (response.redirected && /\/(login|verify-email)(\/|$)/.test(finalUrl.pathname)) {
        throw new Error('Sesi sudah berakhir. Masuk kembali untuk melanjutkan sinkronisasi.');
    }
    if (response.status < 200 || response.status >= 400) {
        let detail = `Server menolak perubahan (${response.status}).`;
        let payload = null;
        try {
            payload = await response.json();
            const validationError = Object.values(payload.errors ?? {}).flat().find((item) => typeof item === 'string');
            if (validationError) {
                detail = validationError;
            } else if (typeof payload.message === 'string') {
                detail = payload.message;
            }
        } catch (error) {
            if (!(error instanceof SyntaxError)) {
                throw error;
            }
        }
        const error = new Error(detail);
        error.conflict = response.status === 409 && payload?.conflict === true;
        throw error;
    }
};

export async function syncOfflineOutbox() {
    if (!navigator.onLine || syncing) {
        return;
    }
    if (syncPromise) {
        return syncPromise;
    }

    syncPromise = (async () => {
        const records = await currentUserRecords();
        const pending = records.filter((record) => record.state === 'pending');
        if (!pending.length) {
            return;
        }

        syncing = true;
        notifyStateChanged();
        let token;
        try {
            token = await requestFreshToken();
        } catch (error) {
            console.error('Offline changes could not refresh the CSRF token.', error);
            await saveRecord({ ...pending[0], state: 'failed', error: error.message });
            return;
        }

        let synchronizedCount = 0;
        for (const record of pending) {
            try {
                await sendRecord(record, token);
                await deleteRecord(record.id);
                synchronizedCount += 1;
                showSuccessToast(`“${record.title}” berhasil disinkronkan.`);
            } catch (error) {
                console.error('Offline change could not be synchronized.', {
                    id: record.id,
                    error,
                });
                await saveRecord({
                    ...record,
                    state: error.conflict ? 'conflict' : 'failed',
                    error: error.message,
                });
                break;
            }
            notifyStateChanged();
        }
        const hasUnsavedForm = [...document.querySelectorAll('form[data-dirty-guard]')]
            .some((form) => typeof window.isDirtyForm === 'function' && window.isDirtyForm(form));
        if (synchronizedCount > 0 && (await currentUserRecords()).length === 0 && !hasUnsavedForm) {
            window.location.reload();
        }
    })()
        .finally(() => {
            syncing = false;
            syncPromise = null;
            notifyStateChanged();
        });

    return syncPromise;
}

export function initializeOfflineOutbox() {
    const activeUserId = userId();
    if (!activeUserId) {
        return;
    }

    try {
        localStorage.setItem('jadwal:offline:last-user', activeUserId);
    } catch (error) {
        console.error('Could not retain the offline account marker.', error);
    }

    void refreshHabitSnapshots(activeUserId)
        .then(() => {
            document.body.dataset.offlineHabitsReady = 'true';
        })
        .catch((error) => {
            console.error('Habit offline snapshot could not be refreshed.', error);
        });

    window.addEventListener('online', () => {
        void syncOfflineOutbox().catch((error) => console.error('Offline sync could not start.', error));
    });
    window.addEventListener('pageshow', () => {
        void updateNetworkBanner().catch((error) => console.error('Offline sync status could not be loaded.', error));
        void syncOfflineOutbox().catch((error) => console.error('Offline sync could not start.', error));
    });

    document.querySelector('[data-outbox-retry]')?.addEventListener('click', () => {
        void (async () => {
            const records = await currentUserRecords();
            for (const record of records.filter((item) => item.state === 'failed')) {
                await saveRecord({ ...record, state: 'pending', error: null });
            }
            await syncOfflineOutbox();
        })().catch((error) => {
            console.error('Offline changes could not be retried.', error);
        });
    });

    document.querySelector('[data-outbox-conflict-discard]')?.addEventListener('click', () => {
        void (async () => {
            const conflict = (await currentUserRecords()).find((record) => record.state === 'conflict');
            if (!conflict || !window.confirm(`Buang salinan offline “${conflict.title}”? Data di server tidak berubah.`)) {
                return;
            }

            await deleteRecord(conflict.id);
            notifyStateChanged();
            await syncOfflineOutbox();
        })().catch((error) => {
            console.error('Offline conflict could not be discarded.', error);
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('form[action$="/logout"]')) {
            return;
        }

        event.preventDefault();
        void clearUserOutbox(activeUserId)
            .then(() => HTMLFormElement.prototype.submit.call(form))
            .catch((error) => {
                console.error('Offline data could not be cleared before logout.', error);
                try {
                    localStorage.removeItem('jadwal:offline:last-user');
                } catch (storageError) {
                    console.error('Offline account marker could not be cleared.', storageError);
                }
                HTMLFormElement.prototype.submit.call(form);
            });
    }, { capture: true });

    void updateNetworkBanner().catch((error) => console.error('Offline sync status could not be loaded.', error));
    void syncOfflineOutbox().catch((error) => console.error('Offline sync could not start.', error));

    navigator.serviceWorker?.addEventListener('message', (event) => {
        if (event.data?.type === 'OFFLINE_OUTBOX_CHANGED') {
            void updateNetworkBanner().catch((error) => console.error('Offline sync status could not be refreshed.', error));
        }
    });
}

export async function clearUserOutbox(targetUserId) {
    const database = await openDatabase();
    const records = await getRecords();

    await Promise.all(records
        .filter((record) => record.userId === String(targetUserId))
        .map((record) => deleteRecord(record.id)));
    const habits = await getHabitSnapshots(String(targetUserId));
    await Promise.all(habits.map((habit) => deleteHabitSnapshot(habit.key)));
    try {
        localStorage.removeItem('jadwal:offline:last-user');
    } catch (error) {
        console.error('Could not clear the offline account marker.', error);
    }
    database.close();
    databasePromise = null;
}

const refreshHabitSnapshots = async (activeUserId) => {
    const forms = [...document.querySelectorAll('form[data-optimistic-action="habit-checkin"][data-offline-queue]')];
    const snapshots = [];
    for (const form of forms) {
        const url = new URL(form.action, window.location.href);
        const match = url.pathname.match(/^\/dashboard\/habits\/(\d+)\/check-in$/);
        if (!match) {
            continue;
        }

        const fields = [];
        for (const [name, value] of new FormData(form)) {
            if (value instanceof File || name === '_token') {
                continue;
            }
            fields.push([name, value]);
        }
        snapshots.push({
            key: `${activeUserId}:${match[1]}`,
            userId: activeUserId,
            url: `${url.pathname}${url.search}`,
            fields,
            title: form.dataset.offlineQueueLabel?.replace(/^Centang:\s*/, '') ?? 'Kebiasaan',
        });
    }

    const existing = await getHabitSnapshots(activeUserId);
    await Promise.all(existing.map((habit) => deleteHabitSnapshot(habit.key)));
    await Promise.all(snapshots.map(saveHabitSnapshot));
};
