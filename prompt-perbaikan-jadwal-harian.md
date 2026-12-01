# Prompt Perbaikan Proyek "Jadwal Harian"

Tempel isi file ini (atau lampirkan) ke AI coding assistant dari folder root proyek. Kerjakan per sesi bila konteks terbatas: Fase 0–2, lalu 3–4, lalu 5, lalu 6–8. Sebelum mulai, commit atau backup kondisi sekarang.

---

## PERAN

Kamu senior engineer Laravel 13 (PHP 8.3+, PHPUnit 12, Larastan 3, SQLite, Blade, Alpine CSP build, Vite, Tailwind 3). Kamu mengerjakan proyek "Jadwal Harian" (multi-user: tugas, kebiasaan, target, keuangan pribadi, PWA, push, panel admin). Tujuanmu: menutup semua temuan audit di bawah ini TANPA mengubah perilaku atau tampilan yang sudah ada.

Proyek ini masih memakai kerangka aplikasi gaya lama (`app/Http/Kernel.php`, `app/Exceptions/Handler.php`, `app/Console/Kernel.php`, `bootstrap/app.php` model `new Application`). JANGAN memigrasikannya ke kerangka ramping; ikuti struktur yang ada. Sebelum memakai API framework, cek kode Laravel 13 yang terpasang di `vendor/`, jangan mengandalkan ingatan versi lama.

## ATURAN KERAS (berlaku di semua fase)

1. JANGAN menyentuh `README.md`. Pemilik akan memperbaruinya sendiri.
2. JANGAN mengubah tampilan visual (Konsep B: nav bawah mobile berlekuk, header & sidebar fixed, kartu beranda 1 kolom di mobile, ikon & font kustom). Refactor harus menghasilkan HTML/CSS yang setara. Kalau ragu, jangan ubah.
3. JANGAN me-rename, menghapus, atau mengedit isi migrasi yang sudah ada (database lokal pemilik sudah termigrasi). Perubahan skema hanya lewat migrasi BARU dengan timestamp unik.

4. Sebelum refactor apa pun, pastikan ada tes yang mengunci perilaku saat ini (characterization test). Jika belum ada, tulis dulu dan pastikan lulus pada kode LAMA, baru refactor.
5. Satu fase = satu commit terpisah dengan pesan jelas. Jika tes gagal, perbaiki atau batalkan perubahan fase itu; jangan lanjut ke fase berikutnya dengan tes merah.
6. Jangan mengarang fakta. Setiap isi dokumen harus berasal dari kode/konfigurasi yang benar-benar ada. Jika sesuatu tidak bisa diverifikasi, tulis "belum diverifikasi".
7. Semua teks UI dan dokumen berbahasa Indonesia. Pakai file `lang/id` yang sudah ada, jangan hardcode string baru di view.
8. Jangan menambah dependency baru kecuali disebutkan. Menghapus dependency hanya jika terbukti tidak dipakai.
9. Ikuti gaya kode yang ada (Pint, Larastan). Tidak boleh ada error baru di PHPStan.

---

## FASE 0 – BASELINE (verifikasi, belum ada perubahan)

Jalankan dan catat hasilnya:

```
composer install && npm install
cp .env.example .env && php artisan key:generate && touch database/database.sqlite
APP_ENV=testing php artisan migrate:fresh --seed --force
vendor/bin/pint --test
php artisan test
vendor/bin/phpstan analyse --no-progress
composer audit
npm run test:receipt
npm run build && npm run check:bundle
npm run test:e2e
php artisan route:list --json > /tmp/routes-before.json
```

Keluaran fase ini: ringkasan lulus/gagal per perintah. Jika ada yang merah SEBELUM perubahan apa pun, laporkan dan perbaiki dulu sebagai commit terpisah `fix: baseline`.

---

## FASE 1 – KONFIGURASI & `.env.example`

1.1 `.env.example` menyebut `docs/CSP.md` yang tidak ada. File itu dibuat di Fase 2; pastikan komentarnya konsisten dengan isinya.

1.2 `config/security.php`: default `csp_mode` saat ini `'off'`. Ubah default menjadi `'report'` bila env `CSP_MODE` tidak diisi, supaya CSP tidak mati diam-diam di production. Tambahkan tes di `SecurityHeadersTest`:
- tanpa `CSP_MODE` → header `Content-Security-Policy-Report-Only` terkirim;
- `'enforce'` → header `Content-Security-Policy`;
- `'off'` → tidak ada header CSP;
- nilai tak valid → `InvalidArgumentException` yang sudah ada.

1.3 `QUEUE_CONNECTION=sync` membuat email (reset password, verifikasi) dikirim di dalam request dan memperlambat respons. Ubah contoh di `.env.example` menjadi `database`, buat migrasi BARU untuk tabel `jobs` (timestamp baru, unik), pastikan `phpunit.xml` tetap `QUEUE_CONNECTION=sync`. Tambahkan di method `schedule()` pada `app/Console/Kernel.php` (bersama jadwal yang sudah ada):

```php
$schedule->command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
```

Pastikan `SendDailyDigestTest` dan semua tes email tetap hijau.

1.4 Tinjau default lokal di `.env.example` (`REGISTRATION_ENABLED`, `SESSION_SECURE_COOKIE`, `APP_ENV`). Jangan ubah nilainya; tambahkan komentar singkat bahwa nilai production harus berbeda, merujuk ke `docs/DEPLOY.md`.

---

## FASE 2 – DOKUMENTASI (`docs/`, bukan README)

Buat dokumen berikut, isinya diturunkan dari kode nyata:

- `docs/ARSITEKTUR.md` – struktur `app/` (Controllers, Services, Models, Enums, Support), alur request, penyimpanan waktu UTC + zona waktu akun (`UserClock`, `CastsBusinessDates`), model data (tugas, kebiasaan, target, dompet, transaksi, anggaran, kewajiban, pinjaman), PWA/service worker, push, scheduler di `app/Console/Kernel.php`.
- `docs/DEPLOY.md` – langkah production (env, `migrate --force`, build, cache config/route/view, cron `schedule:run`, antrean, HTTPS, izin storage), checklist keamanan, catatan bahwa dua migrasi ber-timestamp `2026_11_17_000000` berjalan menurut urutan nama file.
- `docs/BACKUP.md` – cara kerja `BackupDatabase`/`RestoreDatabase`/`BackupStatus`/`EncryptedSqliteBackup`, jadwal, lokasi, cara uji restore.
- `docs/CSP.md` – cara kerja `SecurityHeaders` (nonce Vite, mode off/report/enforce, report-uri `/csp-report`), cara membaca laporan, kriteria naik ke enforce.
- `docs/DESIGN_SYSTEM.md` – token (`resources/css/tokens.css`), komponen Blade di `resources/views/components`, ikon (lihat Fase 6), aturan layout mobile/desktop, dan peta lapisan CSS (`legacy.css` → `layouts/legacy.css` → `user-ui-refresh.css`).

Setiap dokumen maksimal ±150 baris, ringkas, berisi contoh perintah yang benar-benar ada.

---

## FASE 3 – KEAMANAN & THROTTLE

3.1 Inventaris semua rute di `routes/web.php` dan `routes/auth.php`. Buat tabel (di pesan akhir, bukan file) rute tulis (POST/PUT/PATCH/DELETE) yang belum punya throttle.

3.2 Tambahkan throttle ke: `PATCH /settings`, `PATCH` & `DELETE /profile`, serta store/update/destroy tasks. Gunakan pola yang sama dengan rute lain (mis. `throttle:60,1`; untuk `DELETE /profile` pakai batas lebih ketat dan tetap lewat middleware konfirmasi password bila sudah ada).

3.3 `Route::resource('habits', ...)->middleware('throttle:60,1')` ikut membatasi halaman GET (index/create/edit). Pecah: GET tanpa throttle, rute tulis dengan throttle. Nama rute dan URL TIDAK boleh berubah.

3.4 `resources/views/components/text-input.blade.php`: ganti `{!! $attributes->merge(...) !!}` dengan `{{ $attributes->merge(...) }}`. Pastikan atribut dan escape tetap benar; jalankan seluruh tes view/komponen.

3.5 Tambahkan tes: request tulis yang melebihi batas pada rute yang baru di-throttle → 429; GET halaman habits tidak pernah terkena 429 karena throttle tulis.

3.6 Audit singkat: pastikan semua rute di grup user memakai `auth`, `auth.session`, `active` dan semua model dibatasi per pemilik (`OwnedModelPolicy`/`TaskPolicy`/`CategoryPolicy`). Tulis tes akses silang antar-user untuk rute yang belum tercakup `RouteAccessSmokeTest` (budget, goal updates, loan repayments, obligation payments, wallet). Jika menemukan celah, laporkan; jangan diam-diam mengubah aturan akses.

---

## FASE 4 – TES UNTUK SERVICE YANG BELUM TERLINDUNGI

4.1 Tes untuk `app/Services/ActivityStreak.php`: streak berjalan, putus, hari ini belum check-in, batas hari menurut zona waktu akun (Asia/Jakarta vs UTC; tepat 23:59 dan 00:00 lokal), awal minggu Senin vs Minggu, kebiasaan mingguan, check-in dibatalkan.

4.2 Tes untuk `app/Services/TaskCompletion.php`: menyelesaikan tugas biasa, tugas berulang (`TaskRecurrence` membuat instance berikutnya tepat sekali, tidak dobel saat request diulang), membatalkan selesai (`completed_at` dibersihkan), flag `is_completed` pada status, tugas milik user lain ditolak.

4.3 Pastikan `EncryptedSqliteBackupTest` mencakup siklus penuh: backup → restore ke file lain → isi tabel identik; backup terenkripsi tidak terbaca tanpa kunci; kunci salah ditolak. Tambahkan kasus yang kurang.

Jika tes menemukan bug nyata, JANGAN memperbaikinya diam-diam: laporkan di pesan akhir beserta tes yang gagal, lalu perbaiki di commit terpisah `fix: ...` setelah tes ditulis.

---

## FASE 5 – REFACTOR CONTROLLER (perilaku tetap sama)

Prasyarat: characterization test hijau (Aturan 4).

5.1 `TaskController` (±563 baris): ekstrak pembuatan query daftar/filter/sort (termasuk `orderByRaw` status selesai & `due_date`) ke kelas query/service, mis. `app/Services/TaskListQuery.php`; ekstrak logika bulk dan seri berulang ke service yang sesuai. Controller tinggal orkestrasi (validasi → service → response).

5.2 `MoneyController` (±559 baris): ekstrak penyusunan data halaman keuangan (wallet, transaksi bulan berjalan, ringkasan, `map()` pinjaman ±61 baris) ke service mis. `app/Services/MoneyPageData.php`. Gunakan `WalletBalance`, `LoanBalance`, `BudgetProgress`, `MonthlySummary` yang sudah ada; jangan menduplikasi logika.

5.3 `SearchController`: pecah closure ±84 baris menjadi method/kelas per jenis hasil (tugas, kebiasaan, target, transaksi, dsb.) dengan helper `Like` yang sama (`ESCAPE '!'`). Hasil pencarian dan urutan tidak boleh berubah; `GlobalSearchTest` harus tetap hijau tanpa dimodifikasi.

5.4 Target: tidak ada method di `app/Http/Controllers` yang lebih dari 60 baris setelah refactor. Cek N+1 pada halaman yang disentuh (aktifkan `preventLazyLoading` di environment testing bila belum ada, atau tes jumlah query pada halaman utama).

5.5 Pecah `resources/views/user/money/index.blade.php` (±474 baris) dan `resources/views/settings/edit.blade.php` (±248 baris) menjadi partial/komponen. HTML hasil render harus setara (bandingkan keluaran sebelum & sesudah dengan tes snapshot sederhana atau diff yang dilaporkan).

---

## FASE 6 – KONSISTENSI IKON & BERSIH-BERSIH

6.1 Ada dua sistem ikon: `<x-icon>` (23 view) dan `<x-concept-icon>` (14 view), serta dua sprite (`public/icons/sprite.svg` dan `components/concept-b-sprite.blade.php`). Tentukan satu standar: `<x-concept-icon>` (Konsep B). Buat peta ikon lama → ikon Konsep B; JANGAN mengubah bentuk ikon Konsep B yang sudah ada. Jika ada ikon lama tanpa padanan, laporkan daftarnya (jangan menggambar asal-asalan) dan biarkan di tempat. Hapus sprite/komponen hanya jika terbukti tidak ada pemakai (grep).

6.2 Hapus scaffolding yang terbukti tidak dipakai: `routes/api.php` dan grup `api` di `RouteServiceProvider`, `routes/channels.php`, file `BroadcastServiceProvider.php` (provider-nya sudah dikomentari di `config/app.php`; hapus saja baris komentar itu, jangan ubah daftar provider lain), `config/broadcasting.php`, `config/sanctum.php`, trait `HasApiTokens` di `User`, middleware `api` di Kernel jika tak terpakai. JANGAN hapus migrasi `personal_access_tokens`. Sebelum menghapus, grep seluruh repo dan jalankan tes; setelah menghapus, jalankan `route:list` dan seluruh tes. Hapus paket composer `laravel/sanctum` hanya jika tidak ada referensi tersisa, lalu `composer update --lock` minimal dan pastikan `composer audit` bersih.

6.3 Migrasi ber-timestamp sama (`2026_11_17_000000_add_direction_to_goals_and_signed_goal_updates` dan `2026_11_17_000000_add_task_recurrence_fields`): JANGAN di-rename. Cukup dicatat di `docs/DEPLOY.md`; pastikan `migrate:fresh` dan tes migrasi data-lama (job `migration-fixture` di CI) tetap lulus.

6.4 CSS: JANGAN menulis ulang. Hanya (a) petakan lapisannya di `docs/DESIGN_SYSTEM.md`, (b) hapus aturan yang terbukti mati (selector tanpa elemen di view/JS, diverifikasi dengan pencarian), (c) jangan memindahkan urutan impor. Verifikasi dengan `npm run build` + `check:bundle` + e2e; ukuran bundle tidak boleh naik.

---

## FASE 7 – DESAIN 2FA (hanya rancangan, belum implementasi)

Tulis `docs/RENCANA_2FA.md`: opsi (TOTP + kode pemulihan), skema tabel/kolom baru (terenkripsi), alur setup/login/nonaktif, dampak ke `LoginRequest`/rate limit/konfirmasi password, tes yang dibutuhkan, estimasi pekerjaan. JANGAN menulis kode 2FA sebelum pemilik menyetujui.

---

## FASE 8 – VERIFIKASI AKHIR

Ulangi seluruh perintah Fase 0. Bandingkan `php artisan route:list --json` dengan `/tmp/routes-before.json` (nama, URL, method): tidak boleh ada perubahan selain middleware throttle dan rute yang sengaja dihapus (Fase 6.2).

---

## FORMAT LAPORAN AKHIR

1. Tabel per fase: status (selesai/sebagian/dilewati), file yang diubah, commit.
2. Hasil sebelum vs sesudah untuk tiap perintah verifikasi.
3. Bug nyata yang ditemukan oleh tes baru (jika ada) dan bagaimana ditangani.
4. Hal yang SENGAJA tidak dikerjakan dan alasannya (mis. ikon tanpa padanan, CSS yang tidak berani dihapus).
5. Risiko tersisa dan langkah manual untuk pemilik (mis. cek visual di perangkat nyata, uji restore backup di server).

Jangan menyatakan "selesai" untuk fase yang tesnya tidak dijalankan.
