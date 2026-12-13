# Jadwal Harian

Aplikasi pengelolaan jadwal multi-user berbasis Laravel 13 dan PHP 8.3+. Data pribadi dibatasi menurut pemilik; kategori tugas dikelola admin dan digunakan bersama. Jadwal disimpan dalam UTC dan ditampilkan menurut zona waktu akun (default `Asia/Jakarta`). Database bawaan adalah SQLite dengan WAL dan transaksi `IMMEDIATE`.

## Fitur

- CRUD tugas, pencarian, filter status, dan filter tenggat.
- Kalender bulanan, jam mulai/selesai, serta peringatan jadwal bentrok.
- Dashboard dan kalender terpadu untuk tugas, kebiasaan, target, serta agenda harian.
- Catatan kebiasaan dengan jadwal, check-in yang bisa dibatalkan, dan statistik beruntun.
- Keuangan pribadi: dompet, kategori, transaksi, transfer, penyesuaian saldo, tagihan, cicilan, utang, dan piutang.
- Laporan keuangan bulanan dengan kategori pengeluaran terbesar dan perbandingan bulan sebelumnya.
- Target angka/tabungan/kebiasaan, mode privasi nominal, serta ringkasan harian email dan push opsional.
- PWA, pencarian global, ekspor data, serta pemindaian struk dengan OCR di browser.
- Landing page publik dengan kebijakan privasi, syarat penggunaan, bantuan/FAQ, dan kontak.
- Pengaturan zona waktu, awal minggu, tema, jadwal ringkasan email, privasi nominal, dan kartu dashboard.
- Kategori berwarna, verifikasi email opsional, foto profil privat yang dapat dikelola dari halaman Profil, dan panel admin untuk mencari/filter akun, melihat ringkasan akun, mengelola status dan role, serta mengirim tautan reset password.
- Backup SQLite dan foto profil terenkripsi, dengan dukungan salinan offsite ke S3.

## Persyaratan

- PHP 8.3 atau lebih baru dengan ekstensi PDO SQLite (`pdo_sqlite`).
- Composer.
- Node.js dan npm untuk aset frontend, OCR, dan tes JavaScript.

## Instalasi lokal (PowerShell)

Jalankan dari folder proyek:

```powershell
composer install
npm install
if (-not (Test-Path .\.env)) {
    Copy-Item .env.example .env
}
if (-not (Test-Path .\database\database.sqlite)) {
    New-Item -ItemType File -Path .\database\database.sqlite | Out-Null
}
php artisan key:generate
php artisan migrate --seed
```

Jika ingin memakai pemindaian struk saat menjalankan Vite, siapkan aset OCR terlebih dahulu. Perintah ini mengunduh data bahasa Indonesia dari GitHub jika aset belum tersedia; `npm run build` menjalankannya otomatis.

```powershell
npm run copy:ocr
```

Jalankan aplikasi dan Vite pada dua terminal:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Buka `http://localhost:8000`. Seeder menyiapkan status tugas bawaan. Untuk membuat akun admin pertama, jalankan `php artisan admin:create admin@example.com --name=Admin`; perintah akan meminta password secara tersembunyi.

Pada environment `local`, `php artisan migrate --seed` atau `php artisan db:seed` juga menyiapkan data demo yang aman diulang. Akun demo: `demo@example.test` dengan password `password`; ganti atau hapus akun ini sebelum aplikasi dapat diakses pihak lain. Seeder demo tidak berjalan di testing atau production.

Secara default, verifikasi email dinonaktifkan agar pendaftaran dan login lokal tidak mengirim email. Untuk mengaktifkannya, atur `AUTH_EMAIL_VERIFICATION=true` dan konfigurasi mailer (contohnya `MAIL_MAILER=log` untuk mencatat email verifikasi lokal di `storage/logs/laravel.log`). Untuk penggunaan online, atur provider email yang benar dan HTTPS.

Atur `SUPPORT_EMAIL` ke alamat dukungan publik sebelum membuka aplikasi. Alamat ini ditampilkan di halaman Kontak dan tautan email pengguna.

Registrasi dapat ditutup dengan `REGISTRATION_ENABLED=false`. Ringkasan email dan pengingat push bersifat opsional. Pengguna mengatur ringkasan di Pengaturan; push diaktifkan per perangkat dan memerlukan HTTPS serta kunci VAPID. Buat satu pasangan kunci dengan `php -r "require 'vendor/autoload.php'; echo json_encode(Minishlink\\WebPush\\VAPID::createVapidKeys(), JSON_PRETTY_PRINT);"`; simpan `VAPID_PRIVATE_KEY` hanya di secret manager, lalu atur `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, dan `VAPID_SUBJECT`. Jangan buat ulang kunci pada setiap rilis.

Scheduler menjalankan ringkasan email dan worker antrean setiap menit, backup terenkripsi pukul 02:30, pemeriksaan backup pukul 03:30, serta pembersihan data kedaluwarsa pukul 03:00. Untuk menjalankannya, panggil `php artisan schedule:run` setiap menit. Contoh cron Linux:

```cron
* * * * * cd /path/to/jadwal-harian && php artisan schedule:run >> /dev/null 2>&1
```

Di Windows, buat tugas terjadwal yang menjalankan `php artisan schedule:run` setiap menit dengan direktori kerja proyek. Pastikan PHP CLI yang dipakai tugas sama dengan versi PHP aplikasi.

## Backup dan pemulihan

Backup otomatis menggunakan SQLite snapshot yang konsisten, menyertakan foto profil, dan menghasilkan arsip terenkripsi. Atur `BACKUP_ENCRYPTION_KEY` sebagai kunci base64 dari 32 byte acak; simpan kuncinya terpisah dari file backup dan jangan menggantinya jika arsip lama masih perlu dipulihkan. Direktori default adalah `storage/app/backups`.

```powershell
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
php artisan app:backup-database
php artisan app:backup-status
```

Backup dijalankan otomatis setiap hari. Salinan S3 bersifat opsional dan memerlukan AWS CLI, kredensial AWS, `BACKUP_OFFSITE_S3_BUCKET`, serta `BACKUP_OFFSITE_STATUS_FILE`. Status backup memeriksa usia arsip lokal dan, jika S3 dikonfigurasi, usia salinan offsite.

Untuk memulihkan, aktifkan maintenance mode, hentikan worker tambahan, lalu berikan nama file backup yang tersimpan di direktori backup:

```powershell
php artisan down
php artisan app:restore-database jadwal-YYYYMMDD-HHMMSS-xxxxxxxx.sqlite.gz.enc
php artisan up
```

Perintah pemulihan meminta konfirmasi, mengganti database dan foto profil aktif, serta membuat backup otomatis sebelum menggantinya. Backup/pemulihan bawaan ini hanya untuk SQLite.

## Tes, pemeriksaan, dan build

```powershell
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress
npm run test:receipt
npm run build
npm run check:bundle
```

PHPUnit memakai SQLite `:memory:` yang terpisah dari database aplikasi, sehingga migrasi ulang saat test tidak menghapus akun atau data lokal.

Halaman pratinjau komponen tersedia di `/styleguide` saat lingkungan aplikasi `local`.

## Checklist sebelum online

- Atur `APP_ENV=production` dan `APP_DEBUG=false`; buat `APP_KEY` sekali dan simpan dengan aman.
- Pastikan `.env`, file database SQLite, kunci backup, dan kunci VAPID tidak dimasukkan ke repository publik. Tutup registrasi jika aplikasi tidak menerima pengguna umum.
- Tinjau kebijakan privasi dan syarat penggunaan terhadap provider serta praktik retensi yang benar-benar dipakai pada deployment.
- Aktifkan HTTPS, atur SMTP untuk verifikasi email, dan pastikan izin folder `storage` serta `bootstrap/cache` benar.
- Jalankan `php artisan migrate --force` saat deployment, lalu build aset dengan `npm run build` (memerlukan jaringan jika data OCR belum tersedia).
- Gunakan `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache` setelah konfigurasi produksi siap.
- Jalankan `php artisan db:seed --force` untuk menyiapkan status tugas bawaan; seeder data demo hanya berjalan pada environment `local`.
- Jadwalkan cron `schedule:run` setiap menit agar antrean, ringkasan email, backup, dan pembersihan data berjalan.
- Atur kunci backup, periksa `php artisan app:backup-status`, simpan salinan terenkripsi di lokasi terpisah, dan lakukan latihan pemulihan. Jangan menyalin file SQLite aktif secara biasa ketika ada penulisan.
- Pastikan semua akun demo dihapus/nonaktif, akun admin dibuat terpisah, dan konfigurasi email diuji sebelum membuka akses publik.

SQLite memadai untuk penggunaan kecil dengan satu server dan sedikit penulisan bersamaan. Pertimbangkan MySQL atau PostgreSQL jika mulai sering menemui database-busy/lock, banyak pengguna menulis bersamaan, aplikasi dijalankan pada beberapa server, atau dibutuhkan replikasi dan pemulihan yang lebih kuat.
