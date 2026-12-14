(() => {
    const databaseName = 'jadwal-offline-outbox';
    const storeName = 'outbox';
    let userId = null;
    try {
        userId = localStorage.getItem('jadwal:offline:last-user');
    } catch (error) {
        console.error('The offline account marker could not be read.', error);
    }
    const form = document.getElementById('offline-task-form');
    const status = document.getElementById('offline-status');
    const list = document.getElementById('offline-queue-list');
    const habitList = document.getElementById('offline-habit-list');
    const retry = document.getElementById('offline-retry');

    const uuid = () => {
        if (typeof crypto.randomUUID === 'function') {
            return crypto.randomUUID();
        }

        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    };

    const openDatabase = () => new Promise((resolve, reject) => {
        const request = indexedDB.open(databaseName, 2);
        request.onupgradeneeded = () => {
            if (!request.result.objectStoreNames.contains(storeName)) {
                request.result.createObjectStore(storeName, { keyPath: 'id' });
            }
            if (!request.result.objectStoreNames.contains('habits')) {
                request.result.createObjectStore('habits', { keyPath: 'key' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error ?? new Error('Basis data offline gagal dibuka.'));
    });

    const readRecords = async () => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, 'readonly');
            const request = transaction.objectStore(storeName).getAll();
            request.onsuccess = () => resolve(request.result.filter((record) => record.userId === userId));
            request.onerror = () => reject(request.error ?? new Error('Antrean offline gagal dibaca.'));
        });
    };

    const readHabitSnapshots = async () => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction('habits', 'readonly');
            const request = transaction.objectStore('habits').getAll();
            request.onsuccess = () => resolve(request.result.filter((habit) => habit.userId === userId));
            request.onerror = () => reject(request.error ?? new Error('Daftar kebiasaan offline gagal dibaca.'));
        });
    };

    const saveRecord = async (record) => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, 'readwrite');
            transaction.objectStore(storeName).put(record);
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error ?? new Error('Perubahan offline gagal disimpan.'));
        });
    };

    const deleteRecord = async (id) => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, 'readwrite');
            transaction.objectStore(storeName).delete(id);
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error ?? new Error('Perubahan tersinkron gagal dibersihkan.'));
        });
    };

    const deleteHabitSnapshot = async (key) => {
        const database = await openDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction('habits', 'readwrite');
            transaction.objectStore('habits').delete(key);
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error ?? new Error('Kebiasaan offline gagal diperbarui.'));
        });
    };

    const refreshQueue = async () => {
        const records = (await readRecords()).sort((left, right) => left.createdAt - right.createdAt);
        list.replaceChildren();
        records.forEach((record) => {
            const item = document.createElement('li');
            item.textContent = `${record.title}${record.state === 'conflict'
                ? ` — konflik: ${record.error}`
                : (record.state === 'failed'
                    ? ` — gagal: ${record.error}`
                    : ' — menunggu sinkronisasi')}`;
            list.append(item);
        });
        const habits = (await readHabitSnapshots()).sort((left, right) => left.title.localeCompare(right.title));
        habitList.replaceChildren();
        habits.forEach((habit) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = `Tandai selesai: ${habit.title}`;
            button.addEventListener('click', async () => {
                const id = uuid();
                try {
                    await saveRecord({
                        id,
                        userId,
                        url: habit.url,
                        method: 'POST',
                        fields: habit.fields,
                        title: `Centang: ${habit.title}`,
                        state: 'pending',
                        createdAt: Date.now(),
                    });
                    await deleteHabitSnapshot(habit.key);
                    await refreshQueue();
                    status.textContent = `“${habit.title}” disimpan di perangkat dan menunggu sinkronisasi.`;
                    if (navigator.onLine) {
                        await sync();
                    }
                } catch (error) {
                    status.textContent = `Kebiasaan tidak berhasil disimpan. ${error.message}`;
                }
            });
            item.append(button);
            habitList.append(item);
        });
        return records;
    };

    const sync = async () => {
        if (!navigator.onLine || !userId) {
            return;
        }
        status.textContent = 'Menyinkronkan perubahan...';

        let tokenResponse;
        try {
            tokenResponse = await fetch('/dashboard/sync/token', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
        } catch (error) {
            status.textContent = `Koneksi belum tersedia. Perubahan tetap tersimpan. ${error.message}`;
            return;
        }
        if (!tokenResponse.ok || tokenResponse.redirected) {
            status.textContent = 'Sesi perlu diperbarui. Masuk kembali saat koneksi tersedia; antrean tidak dihapus.';
            return;
        }

        const tokenData = await tokenResponse.json();
        if (String(tokenData.user_id) !== userId || typeof tokenData.token !== 'string') {
            status.textContent = 'Akun yang aktif berbeda. Antrean tetap tersimpan untuk akun asal.';
            return;
        }

        for (const record of (await refreshQueue()).filter((item) => item.state === 'pending')) {
            try {
                const url = new URL(record.url, window.location.origin);
                if (url.origin !== window.location.origin || !url.pathname.startsWith('/dashboard/')) {
                    throw new Error('Alamat sinkronisasi tidak valid.');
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
                if (!response.ok || response.redirected) {
                    throw new Error(`Server belum menerima perubahan (${response.status}).`);
                }
                await deleteRecord(record.id);
            } catch (error) {
                await saveRecord({ ...record, state: 'failed', error: error.message });
                status.textContent = `Gagal menyinkronkan “${record.title}”. Data tetap tersimpan dan bisa dicoba lagi.`;
                await refreshQueue();
                return;
            }
            await refreshQueue();
        }

        const remaining = await refreshQueue();
        if (!remaining.length) {
            status.textContent = 'Semua perubahan sudah tersinkron. Membuka aplikasi...';
            window.location.reload();
        } else if (remaining.some((record) => record.state === 'failed')) {
            status.textContent = 'Sebagian perubahan gagal. Data tetap tersimpan di perangkat.';
        } else {
            status.textContent = 'Perubahan masih menunggu koneksi.';
        }
    };

    if (!userId) {
        form.hidden = true;
        status.textContent = 'Untuk menyimpan offline, buka aplikasi dan masuk ke akun ini saat online terlebih dahulu.';
    } else {
        void refreshQueue().then((records) => {
            status.textContent = records.length
                ? `${records.length} perubahan tersimpan di perangkat.`
                : 'Tugas yang dibuat di sini akan menunggu koneksi internet.';
        }).catch((error) => {
            status.textContent = `Antrean offline tidak bisa dibuka. ${error.message}`;
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!userId) {
            status.textContent = 'Masuk ke akun saat online terlebih dahulu agar catatan aman untuk akunmu.';
            return;
        }
        if (!form.reportValidity()) {
            return;
        }

        const id = uuid();
        const fields = [...new FormData(form)].map(([name, value]) => [name, value]);
        fields.push(['client_uuid', id]);
        const title = String(fields.find(([name]) => name === 'title')?.[1] ?? 'Tugas');
        try {
            await saveRecord({
                id,
                userId,
                url: '/dashboard/tasks',
                method: 'POST',
                fields,
                title,
                state: 'pending',
                createdAt: Date.now(),
            });
            form.reset();
            status.textContent = `“${title}” disimpan di perangkat. Akan dikirim saat online.`;
            await refreshQueue();
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.ready.then((registration) => {
                    if (registration.sync && typeof registration.sync.register === 'function') {
                        return registration.sync.register('jadwal-offline-outbox');
                    }
                    return undefined;
                }).catch((error) => console.error('Background sync registration failed.', error));
            }
            if (navigator.onLine) {
                await sync();
            }
        } catch (error) {
            status.textContent = `Tugas tidak berhasil disimpan. ${error.message}`;
        }
    });

    retry.addEventListener('click', () => {
        if (navigator.onLine) {
            void (async () => {
                for (const record of await refreshQueue()) {
                    if (record.state === 'failed') {
                        await saveRecord({ ...record, state: 'pending', error: null });
                    }
                }
                await sync();
            })().catch((error) => {
                status.textContent = `Perubahan tetap tersimpan. ${error.message}`;
            });
        } else {
            window.location.reload();
        }
    });
    window.addEventListener('online', () => void sync());
    window.addEventListener('offline', () => {
        status.textContent = 'Kamu sedang offline. Catatan baru tetap disimpan di perangkat.';
    });
})();
