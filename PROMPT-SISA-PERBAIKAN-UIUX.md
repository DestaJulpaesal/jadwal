# Prompt: Sisa Perbaikan UI/UX Jadwal Harian

Salin seluruh isi di bawah ini ke AI coding (Claude Code, Cursor, dll.) dan lampirkan proyeknya.

---

Kamu adalah engineer Laravel (Blade + Alpine + Tailwind, bahasa UI Indonesia) yang mengerjakan proyek "Jadwal Harian".
Baca dulu `CATATAN-UIUX.md` di root proyek, lalu kerjakan sisa perbaikan UI/UX di bawah. Cari juga penanda `TODO(UIUX)` di kode.

## Aturan

- Jangan ubah perilaku yang sudah benar. Pakai komponen yang sudah ada (`x-button`, `x-field`, `x-money-input`, `x-bottom-sheet`, `x-empty-state`, `x-segmented`, `x-subnav`, `x-progress-bar`).
- Semua teks UI berbahasa Indonesia, nada ramah seperti yang sudah ada. Teks baru taruh di `lang/id/ui.php` bila polanya sudah begitu.
- Jaga aksesibilitas: tombol minimal 44px, label terhubung ke input, `aria-live` untuk status, jangan andalkan warna saja, dan dark mode tetap jalan (`html[data-color-scheme="dark"]`).
- Kerjakan per kelompok. Setiap kelompok: ubah kode, tambah/ubah test Feature bila perlu, jalankan `php artisan test` dan `npm run build`.
- Di akhir, update `CATATAN-UIUX.md` (pindahkan yang selesai ke "Sudah dikerjakan", sisanya tetap di "Belum dikerjakan") dan hapus `TODO(UIUX)` yang sudah beres.

## Kelompok 1: Dashboard dan Tugas

1. **Badge lonceng header** (`resources/views/layouts/user.blade.php`): tampilkan jumlah item "Perlu perhatian". Pindahkan logika hitung tugas terlambat + `AgendaService::attentionFor` ke satu service bersama, panggil dari view composer di `AppServiceProvider` (cache singkat per request), dan pakai service yang sama di `UserController` agar angka konsisten. Badge disembunyikan bila 0 dan punya teks sr-only (mis. "3 hal perlu perhatian").
2. **"Perlu perhatian" jadi tab sungguhan** di `home-subnav`: `?tab=attention` hanya menampilkan section attention (+ hero), tab "Hari ini" menampilkan sisanya.
3. **Hilangkan duplikasi angka kebiasaan** di dashboard (kartu hero, kartu "Progres kebiasaan hari ini", section "Kebiasaan hari ini"). Pertahankan satu ringkasan di hero dan satu daftar; kartu progres boleh digabung ke hero atau dibuat menghitung tugas + kebiasaan dengan label jelas.
4. **Daftar tugas** (`tasks/index`):
   - Tambah checkbox "Pilih semua" (update `task-bulk-actions.js`).
   - Bar aksi massal muncul/sticky hanya saat ada tugas terpilih.
   - Beri gaya visual untuk tugas selesai (judul dicoret/redup + badge).
   - Gunakan flag status `is_completed`, bukan string `'Selesai'` (lihat `x-task-actions`).
5. **Fitur prioritas tugas**: tambah kolom `priority` (enum rendah/sedang/tinggi, default sedang) lewat migrasi; field di form tugas (`x-segmented`); badge di daftar dan dashboard; filter dan urutan "prioritas" di `TaskListQuery`; validasi, factory/seeder/test. Setelah ini beres, copy landing "tentukan prioritas" boleh dikembalikan.

## Kelompok 2: Kebiasaan dan Target

6. **Form target** (`user/goals/form.blade.php`): tampilkan Satuan, Kebiasaan terkait, dan Dompet terkait sesuai jenis target dengan `data-conditional-field`:
   - angka → satuan
   - kebiasaan → pilih kebiasaan
   - tabungan → pilih dompet + nilai diformat Rupiah pakai `x-money-input`

   Pindahkan hanya "Nilai awal" dan "Catatan" ke pengaturan lanjutan.
7. **Daftar target**: input "Catat" menampilkan satuan di samping/placeholder, dan tambah tombol cepat +/−.

## Kelompok 3: Keuangan

8. **Transaksi** (`money/index`, section transactions):
   - Tambah filter dompet, kategori, jenis, dan pencarian catatan (GET, auto-submit, tampilkan jumlah filter aktif + tombol reset).
   - Tampilkan total harian per grup tanggal.
   - Beri ikon berbeda untuk pemasukan, pengeluaran, dan transfer (bukan hanya warna).
9. **Sheet "Catat transaksi"**: urutan baru: jenis → nominal → dompet → tanggal → kategori → catatan. Blok scan struk jadi opsional (`<details>` tertutup). Tombol Simpan sticky di dasar sheet.
10. **Navigasi bulan**: ganti `<input type="month">` di Transaksi, Anggaran, dan Laporan dengan komponen bersama `x-month-switcher` (tombol Sebelumnya/Berikutnya + label bulan + "Bulan ini"), supaya Firefox/Safari desktop tidak jatuh ke kolom teks.
11. **Laporan** (`user/reports/index`):
    - Tambah grafik tren pemasukan vs pengeluaran 6 bulan terakhir (SVG/CSS ringan tanpa library baru, dengan alternatif tabel untuk screen reader).
    - Tambah rincian kategori pemasukan.
    - Hapus `section=reports` yang duplikat di `money/index` beserta kode controller/data yang tidak terpakai.
12. **Tagihan**: rapikan form bayar (tampilkan periode yang dibayar di dalam form, pindahkan ke bottom-sheet "Tandai dibayar"); ringkas daftar periode (3 terdekat + "Lihat semua").
    **Utang-piutang**: tambah tombol "Lunasi penuh" yang mengisi nominal = sisa.

## Kelompok 4: Kalender, Auth, Landing

13. **Kalender**:
    - Tombol "Tambah tugas" dan empty state di tanggal terpilih membawa `?date=YYYY-MM-DD` ke `tasks.create` dan mengisi waktu mulai/tenggat default.
    - Tambah info bila ada tugas tanpa jadwal ("N tugas belum dijadwalkan" + link).
14. **Halaman lupa sandi, reset sandi, verifikasi email, konfirmasi sandi**: pakai layout dan gaya yang sama dengan login/register (hero card, input `.fld`, tombol, maskot), bukan layout polos. Perbarui `layouts/guest.blade.php` dan `login.css`.
15. **Penanda wajib/opsional**: seragamkan satu gaya di seluruh aplikasi (auth, form kebiasaan, halaman lupa sandi).
16. **Istilah**: Tagihan/Cicilan (hindari "pengingat" sebagai nama fitur). Tombol buat baru pakai "Tambah …", kecuali "Catat" untuk transaksi/pembayaran.
17. **Landing dan auth**:
    - Tambah kartu fitur Keuangan (dompet, anggaran, scan struk), Target, dan Laporan; tambah satu pratinjau/mockup aplikasi; grid kartu tetap rapi di mobile.
    - Tile "Lihat dulu isinya" di login: hapus atau jadikan jelas non-tombol.
    - Register: sisakan satu penjelasan aturan sandi (checklist) dan tambah tombol tampilkan di kolom ulangi sandi.

## Kelompok 5: Komponen dan Lain-lain

18. **`x-bottom-sheet`**: dukung swipe-ke-bawah untuk menutup di mobile (handle yang sudah digambar harus berfungsi), tetap bisa ditutup dengan Esc dan tombol Tutup.
19. **Kurangi DOM berat**: di daftar tugas, kebiasaan, tagihan, utang, dan transaksi, ganti satu bottom-sheet + modal konfirmasi per item dengan satu sheet/modal bersama yang diisi lewat data-attribute atau Alpine store.
20. **Pengaturan**: pratinjau tema langsung saat select diganti (set `data-theme` sementara, batalkan bila tidak disimpan).
21. **`public/offline.html`**: tombol "Coba lagi" me-reload halaman yang sedang dibuka (bukan ke `/`), dan dukung `prefers-color-scheme: dark`.

## Catatan akhir

- Setelah selesai, beri ringkasan: apa yang dikerjakan, file yang diubah, test yang ditambah, dan apa yang sengaja ditunda beserta alasannya.
- Bila ada keputusan desain ambigu, pilih opsi paling sederhana yang konsisten dengan pola yang sudah ada, dan catat di `CATATAN-UIUX.md`.
