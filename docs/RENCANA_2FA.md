# Rencana 2FA

Dokumen ini rancangan saja. Tidak ada kode 2FA pada fase ini.

## Pilihan

Gunakan TOTP RFC 6238 sebagai faktor utama, dengan kode pemulihan sekali pakai untuk kehilangan perangkat. Jangan kirim OTP lewat email sebagai faktor utama. Library baru belum dipilih; verifikasi dependency dan audit keamanan sebelum implementasi.

## Data dan enkripsi

Buat migration baru setelah desain disetujui:

- `users.two_factor_enabled` boolean default `false`.
- `users.two_factor_secret` nullable text terenkripsi memakai Laravel encrypted cast.
- `users.two_factor_confirmed_at` nullable timestamp.
- Tabel `two_factor_recovery_codes`: `id`, `user_id`, `code_hash`, `used_at`, timestamps; foreign key cascade.

Simpan hash kode pemulihan, bukan kode asli. Jangan log secret, QR provisioning URI, atau kode pemulihan. Backup database ikut melindungi secret terenkripsi; kunci aplikasi harus tetap rahasia dan persisten.

## Alur setup

1. Pengguna membuka pengaturan setelah autentikasi.
2. Minta konfirmasi kata sandi.
3. Buat secret sementara, tampilkan QR/URI provisioning sekali.
4. Verifikasi satu kode TOTP.
5. Simpan secret terenkripsi, tandai `two_factor_confirmed_at`, lalu tampilkan kode pemulihan satu kali.
6. Minta pengguna mengonfirmasi bahwa kode sudah disimpan.

Secret belum aktif sebelum langkah verifikasi selesai. Regenerasi recovery codes memerlukan kata sandi dan TOTP yang valid.

## Alur login

`LoginRequest` tetap memvalidasi email, kata sandi, akun aktif, dan rate limit yang sudah ada. Setelah kata sandi benar untuk akun 2FA, jangan buat sesi penuh. Simpan ID pengguna dalam sesi sementara, batasi usia challenge, lalu tampilkan form TOTP atau satu recovery code.

Buat sesi penuh hanya setelah faktor kedua benar. Recovery code yang dipakai harus di-invalidasi atomik. Logout dan session regeneration tetap mengikuti `AuthenticatedSessionController`.

Tambahkan rate limit terpisah untuk challenge 2FA berdasarkan akun dan IP. Jangan ungkap apakah email memiliki 2FA saat login gagal. Hapus challenge saat sukses, logout, kedaluwarsa, atau gagal melebihi batas.

## Nonaktif

Nonaktifkan 2FA hanya setelah konfirmasi kata sandi dan TOTP/recovery code valid. Hapus secret dan recovery-code hashes dalam transaksi. Catat audit event tanpa secret atau kode.

## Dampak kode

- `app/Http/Requests/Auth/LoginRequest.php`: hasil autentikasi password bercabang ke challenge 2FA.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`: redirect tetap sesudah sesi penuh.
- Settings controller/request/view: setup, konfirmasi, recovery-code regeneration, dan nonaktif.
- Middleware/session: guard challenge agar tidak dianggap sesi login penuh.
- `lang/id`: semua label, error, dan instruksi baru.
- `docs/DEPLOY.md` dan `docs/BACKUP.md`: operasi kunci aplikasi, recovery, dan restore.

## Tes wajib

- setup menolak kata sandi salah dan kode TOTP salah;
- secret belum aktif sebelum konfirmasi;
- login akun tanpa 2FA tetap sama;
- login akun 2FA berhenti di challenge, lalu sukses setelah TOTP benar;
- TOTP kedaluwarsa dan clock skew sesuai library;
- recovery code hanya bisa dipakai sekali;
- rate limit challenge mengembalikan error yang aman;
- challenge tidak bisa dipakai user lain, setelah logout, atau setelah kedaluwarsa;
- nonaktif menghapus secret dan recovery codes;
- akses silang antar-user ditolak;
- secret, QR URI, dan recovery code tidak muncul di log atau response setelah setup;
- backup/restore tetap memulihkan secret terenkripsi hanya dengan `APP_KEY` yang benar.

## Estimasi

- desain dan pemilihan library: 0,5 hari;
- skema, model, dan flow setup/login: 2 hari;
- UI Bahasa Indonesia dan rate limit: 1 hari;
- tes keamanan, browser, dan dokumentasi deploy: 1,5 hari;
- review dan drill recovery: 0,5 hari.

Total perkiraan: 5,5 hari kerja. Implementasi menunggu persetujuan pemilik.
