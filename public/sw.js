const CACHE_PREFIX = 'jadwal-static-';
const CACHE_METADATA_NAME = 'jadwal-cache-metadata';
const CACHE_VERSION_KEY = '/__jadwal-static-version__';
const CACHE_PENDING_VERSION_KEY = '/__jadwal-pending-static-version__';
const MANIFEST_URL = '/build/manifest.json';
const HASHED_ASSET = /^\/build\/assets\/.+-[A-Za-z0-9_-]{8,}\.[A-Za-z0-9]+$/;
const STATIC_FILES = ['/offline.html', '/offline.js'];
const OUTBOX_DATABASE_NAME = 'jadwal-offline-outbox';
const OUTBOX_STORE_NAME = 'outbox';
let activeCacheVersion = null;

const loadManifest = async () => {
    const response = await fetch(MANIFEST_URL, { cache: 'no-store' });
    if (!response.ok) {
        throw new Error('Vite manifest could not be loaded for the offline cache.');
    }

    const bytes = await response.arrayBuffer();
    const manifest = JSON.parse(new TextDecoder().decode(bytes));
    const digest = await crypto.subtle.digest('SHA-256', bytes);
    const version = [...new Uint8Array(digest)]
        .map((byte) => byte.toString(16).padStart(2, '0'))
        .join('');

    return { manifest, version };
};

const readActiveCacheVersion = async () => {
    if (activeCacheVersion) {
        return activeCacheVersion;
    }

    const metadata = await caches.open(CACHE_METADATA_NAME);
    const response = await metadata.match(CACHE_VERSION_KEY);
    activeCacheVersion = response ? await response.text() : null;

    return activeCacheVersion;
};

const collectHashedAssets = (manifest) => {
    const assets = new Set(STATIC_FILES);
    const visited = new Set();
    const visit = (entry) => {
        if (visited.has(entry)) {
            return;
        }
        visited.add(entry);

        if (entry.file) {
            const path = `/${entry.file}`;
            if (HASHED_ASSET.test(path)) {
                assets.add(path);
            }
        }

        (entry.css || []).forEach((path) => {
            const asset = `/${path}`;
            if (HASHED_ASSET.test(asset)) {
                assets.add(asset);
            }
        });
        (entry.assets || []).forEach((path) => {
            const asset = `/${path}`;
            if (HASHED_ASSET.test(asset)) {
                assets.add(asset);
            }
        });
        (entry.imports || []).forEach((key) => {
            if (manifest[key]) {
                visit(manifest[key]);
            }
        });
    };

    Object.values(manifest).forEach(visit);

    return [...assets];
};

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const { manifest, version } = await loadManifest();
        const cache = await caches.open(`${CACHE_PREFIX}${version}`);
        const assets = collectHashedAssets(manifest);
        await cache.addAll(assets);
        const offlinePage = await cache.match('/offline.html');
        if (!offlinePage) {
            throw new Error('The offline fallback page was not cached.');
        }
        await cache.put('/offline', offlinePage);
        const metadata = await caches.open(CACHE_METADATA_NAME);
        await metadata.put(CACHE_PENDING_VERSION_KEY, new Response(version));
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const metadata = await caches.open(CACHE_METADATA_NAME);
        const pendingVersion = await metadata.match(CACHE_PENDING_VERSION_KEY);
        const version = pendingVersion
            ? await pendingVersion.text()
            : (await loadManifest()).version;
        const currentCacheName = `${CACHE_PREFIX}${version}`;
        const cacheNames = await caches.keys();
        await metadata.put(CACHE_VERSION_KEY, new Response(version));
        await metadata.delete(CACHE_PENDING_VERSION_KEY);
        activeCacheVersion = version;
        await Promise.all(cacheNames
            .filter((name) => name.startsWith(CACHE_PREFIX) && name !== currentCacheName)
            .map((name) => caches.delete(name)));
        await self.clients.claim();
    })());
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    } else if (event.data?.type === 'CLEAR_USER_OUTBOX' && typeof event.data.userId === 'string') {
        event.waitUntil(clearUserOutbox(event.data.userId));
    } else if (event.data?.type === 'OFFLINE_OUTBOX_CHANGED' || event.data?.type === 'SYNC_OFFLINE_OUTBOX') {
        event.waitUntil(syncOfflineOutbox());
    }
});

self.addEventListener('sync', (event) => {
    if (event.tag === 'jadwal-offline-outbox') {
        event.waitUntil(syncOfflineOutbox());
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(async () => {
            const version = await readActiveCacheVersion();
            if (!version) {
                return Response.error();
            }

            const cache = await caches.open(`${CACHE_PREFIX}${version}`);
            return (await cache.match('/offline')) || Response.error();
        }));
        return;
    }

    if (HASHED_ASSET.test(url.pathname) || STATIC_FILES.includes(url.pathname)) {
        event.respondWith((async () => {
            const version = await readActiveCacheVersion();
            if (version) {
                const cache = await caches.open(`${CACHE_PREFIX}${version}`);
                const cached = await cache.match(request);
                if (cached) {
                    return cached;
                }
            }

            return fetch(request);
        })());
    }
});

const openOutboxDatabase = () => new Promise((resolve, reject) => {
    const request = indexedDB.open(OUTBOX_DATABASE_NAME, 2);
    request.onupgradeneeded = () => {
        if (!request.result.objectStoreNames.contains(OUTBOX_STORE_NAME)) {
            request.result.createObjectStore(OUTBOX_STORE_NAME, { keyPath: 'id' });
        }
        if (!request.result.objectStoreNames.contains('habits')) {
            request.result.createObjectStore('habits', { keyPath: 'key' });
        }
    };
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error ?? new Error('Offline outbox database could not be opened.'));
});

const readOutboxRecords = async () => {
    const database = await openOutboxDatabase();
    return new Promise((resolve, reject) => {
        const transaction = database.transaction(OUTBOX_STORE_NAME, 'readonly');
        const request = transaction.objectStore(OUTBOX_STORE_NAME).getAll();
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error ?? new Error('Offline outbox could not be read.'));
    });
};

const writeOutboxRecord = async (record) => {
    const database = await openOutboxDatabase();
    return new Promise((resolve, reject) => {
        const transaction = database.transaction(OUTBOX_STORE_NAME, 'readwrite');
        transaction.objectStore(OUTBOX_STORE_NAME).put(record);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error ?? new Error('Offline outbox update failed.'));
    });
};

const removeOutboxRecord = async (id) => {
    const database = await openOutboxDatabase();
    return new Promise((resolve, reject) => {
        const transaction = database.transaction(OUTBOX_STORE_NAME, 'readwrite');
        transaction.objectStore(OUTBOX_STORE_NAME).delete(id);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error ?? new Error('Offline outbox cleanup failed.'));
    });
};

const clearUserOutbox = async (userId) => {
    const records = await readOutboxRecords();
    await Promise.all(records
        .filter((record) => record.userId === userId)
        .map((record) => removeOutboxRecord(record.id)));
    const database = await openOutboxDatabase();
    const habits = await new Promise((resolve, reject) => {
        const transaction = database.transaction('habits', 'readonly');
        const request = transaction.objectStore('habits').getAll();
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error ?? new Error('Offline habit snapshots could not be read.'));
    });
    await Promise.all(habits
        .filter((habit) => habit.userId === userId)
        .map((habit) => new Promise((resolve, reject) => {
            const transaction = database.transaction('habits', 'readwrite');
            transaction.objectStore('habits').delete(habit.key);
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error ?? new Error('Offline habit snapshot could not be cleared.'));
        })));
};

const broadcastOutboxChanged = async () => {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    clients.forEach((client) => client.postMessage({ type: 'OFFLINE_OUTBOX_CHANGED' }));
};

const syncOfflineOutbox = async () => {
    const records = (await readOutboxRecords())
        .filter((record) => record.state === 'pending')
        .sort((left, right) => left.createdAt - right.createdAt);
    if (!records.length) {
        return;
    }

    const tokenResponse = await fetch('/dashboard/sync/token', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });
    if (!tokenResponse.ok || tokenResponse.redirected) {
        throw new Error('Authenticated session is unavailable for offline sync.');
    }

    const tokenData = await tokenResponse.json();
    const userRecords = records.filter((record) => String(record.userId) === String(tokenData.user_id));
    for (const record of userRecords) {
        try {
            const url = new URL(record.url, self.location.origin);
            if (url.origin !== self.location.origin || !url.pathname.startsWith('/dashboard/')) {
                throw new Error('Offline sync URL is not allowed.');
            }

            const body = new FormData();
            record.fields.forEach(([name, value]) => body.append(name, value));
            body.append('_token', tokenData.token);
            const response = await fetch(url, {
                method: record.method,
                body,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': tokenData.token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Client-UUID': record.id,
                },
            });
            const finalUrl = new URL(response.url, self.location.origin);
            if (!response.ok || response.redirected || /\/(login|verify-email)(\/|$)/.test(finalUrl.pathname)) {
                throw new Error(`Offline sync failed (${response.status}).`);
            }

            await removeOutboxRecord(record.id);
        } catch (error) {
            await writeOutboxRecord({ ...record, state: 'failed', error: error.message });
            break;
        }
    }

    await broadcastOutboxChanged();
};

self.addEventListener('push', (event) => {
    const payload = event.data ? event.data.json() : {};
    const title = payload.title || 'Jadwal Harian';

    event.waitUntil(self.registration.showNotification(title, {
        body: payload.body || 'Ada pengingat untuk hari ini.',
        icon: '/icons/jadwal-192.png',
        badge: '/icons/jadwal-192.png',
        actions: payload.snooze_url ? [{ action: 'snooze', title: 'Tunda 15 menit' }] : [],
        data: {
            url: payload.url || '/dashboard',
            snoozeUrl: payload.snooze_url || null,
        },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    if (event.action === 'snooze' && event.notification.data?.snoozeUrl) {
        event.waitUntil(fetch(event.notification.data.snoozeUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        }).catch(() => {}));
        return;
    }
    const target = new URL(event.notification.data?.url || '/dashboard', self.location.origin);
    if (target.origin !== self.location.origin) {
        return;
    }

    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clients) => {
        const client = clients.find((candidate) => new URL(candidate.url).origin === target.origin);
        if (client) {
            await client.focus();
            if (client.url !== target.href) {
                await client.navigate(target.href);
            }

            return;
        }

        await self.clients.openWindow(target.href);
    }));
});
