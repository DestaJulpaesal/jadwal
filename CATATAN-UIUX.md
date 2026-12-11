# Catatan UI/UX Jadwal Harian

## Sudah dikerjakan

### Dashboard dan tugas
- Badge header menghitung item yang perlu perhatian lewat service bersama.
- Tab perhatian menampilkan section perhatian saja; tab Hari ini menampilkan section lainnya.
- Ringkasan kebiasaan dashboard tidak lagi mengulang angka yang sama.
- Daftar tugas mendukung pilih semua, aksi massal kondisional, penanda tugas selesai, prioritas, filter, dan pengurutan prioritas.

### Kebiasaan dan target
- Form target menampilkan isian yang sesuai jenis target, termasuk dompet dan nominal Rupiah untuk target tabungan.
- Progres target menampilkan satuan dan menyediakan penyesuaian cepat.

### Keuangan
- Transaksi memiliki filter, total harian, dan ikon berbeda berdasarkan jenis transaksi.
- Form catat transaksi mengurutkan isian sesuai alur dan menyembunyikan scan struk dalam bagian opsional.
- Transaksi, anggaran, dan laporan memakai navigasi bulan bersama.
- Laporan menampilkan tren enam bulan dan rincian kategori pemasukan; laporan duplikat di halaman keuangan dihapus.
- Form pembayaran tagihan memakai bottom-sheet bersama, riwayat periode diringkas, dan utang/piutang menyediakan tombol Lunasi penuh.

### Kalender, autentikasi, dan landing
- Tugas yang dibuat dari kalender membawa tanggal pilihan dan waktu awal/tenggat bawaan; kalender juga menampilkan tugas tanpa jadwal.
- Halaman autentikasi memakai shell dan gaya form yang seragam, dengan penanda wajib/opsional yang konsisten.
- Tombol tampilkan kata sandi tersedia pada kolom ulangi; checklist syarat sandi hanya ditandai pada daftar syarat.
- Landing menampilkan fitur keuangan, target, laporan, dan pratinjau dashboard responsif.
- Tombol tambah baru memakai ikon dan label aksi yang konsisten.

### Komponen dan lainnya
- Handle bottom-sheet mendukung swipe ke bawah, sementara tombol Tutup dan Escape tetap tersedia.
- Daftar tugas, kebiasaan, tagihan, utang/piutang, dan transaksi memakai satu panel aksi serta satu dialog konfirmasi bersama per halaman.
- Pengaturan menampilkan pratinjau tema sementara; tema tersimpan tetap menjadi pilihan saat perubahan dibatalkan atau halaman dibuka ulang.
- Halaman offline memuat ulang URL saat ini dan mengikuti tema gelap perangkat.

## Belum dikerjakan

- Tidak ada. Seluruh 21 poin pada `PROMPT-SISA-PERBAIKAN-UIUX.md` sudah ditangani.

## Verifikasi

- `php artisan test`: 364 lulus, 2.359 assertions.
- `npm run test:e2e`: 8 lulus.
- `npm run check:bundle`: JavaScript 43,68 KB gzip (batas 50 KB); CSS aplikasi bersama 29,95 KB gzip (batas 36 KB).

## Keputusan implementasi

- Aksi per item disimpan sebagai data pada tombol pemicu, lalu ditampilkan di panel bersama untuk mengurangi DOM berulang tanpa mengubah tujuan aksi.
- Pembayaran tagihan memakai satu sheet yang diisi dari data tombol tagihan terpilih; periode pembayaran tetap ditampilkan di dalam sheet.
- Pratinjau tema hanya berlaku di halaman pengaturan sampai formulir disimpan; navigasi ulang mengembalikan tema akun yang tersimpan.

## Perbaikan performa (2026-12-04)

- Badge perhatian dan streak di header di-cache 30 detik per pengguna (`AppServiceProvider`); setiap aksi tulis menaikkan versi cache lewat `BumpLayoutSummaryVersion` agar angka langsung segar. Dashboard dan halaman streak tetap dihitung langsung.
- Indikator loading muncul setelah 80 ms (sebelumnya 300 ms), konten redup saat pindah halaman, dan state loading dibersihkan saat kembali dari bfcache.
- Animasi masuk halaman ganda dihapus; cross-fade view transition dipersingkat menjadi 90 ms.
- Logo dompet dikompres di tempat (719 KB menjadi sekitar 70 KB), nama file tidak berubah.
- Kolom pencarian global di mobile berubah menjadi ikon di header kecuali di dashboard dan halaman pencarian; di desktop tetap tampil.

## Ikon Kebiasaan (2026-12-04)

- Ikon api (`fl`) kini khusus untuk streak (header dan halaman streak). Kebiasaan memakai ikon baru `hb` (tunas di pot) yang ditambahkan ke `concept-b-sprite` dan daftar simbol di komponen `icon`.
- Dipakai di dashboard, daftar/form kebiasaan, sidebar, navigasi bawah, sheet "Mau tambah apa?", dan hasil pencarian global.

## Ikon otomatis dan menu sidebar (2026-12-04)

- Pustaka ikon item berisi 19 ikon bergaya sama: botol minum, dumbbell, buku, tidur, makan, obat, ibadah, bersih-bersih, laptop, belanja, telepon, surat, mobil, musik, gigi, catatan, matahari, grafik, gerigi. Semua simbol kini berada di satu sprite Konsep B.
- `App\Support\ItemIcon::for($judul, $fallback)` memilih ikon dari kata kunci judul (Indonesia + Inggris, mengenali awalan me-/ber-/di-). Aturan berurutan: frasa spesifik ("minum obat", "sikat gigi", "buka puasa") berada di atas yang umum. Tes: `tests/Unit/ItemIconTest.php`.
- `<x-icon :text="$judul" fallback="hb" />` dipakai di daftar kebiasaan, tugas, dashboard (kebiasaan, tugas, tugas terlambat, jadwal), dan hasil pencarian. Judul tanpa kecocokan memakai ikon fallback jenisnya.
- Menu sidebar: accordion diganti daftar datar berlabel kelompok (Harian, Keuangan, Akun) lewat `layouts/partials/sidebar-menu`. Tidak ada lagi induk yang sama dengan anaknya (Kebiasaan > Kebiasaan, Profil > Profil), dan tiap tujuan punya ikon unik (Ringkasan, Laporan, Pengaturan, Utang-piutang, Target diganti).

## Tahap 3 Daily Schedule: Undo dan Soft Delete

- Hapus tugas, kategori global, kebiasaan, target, dompet, kategori keuangan, anggaran, transaksi, tagihan, dan catatan utang/piutang kini memakai soft delete. Catatan pembayaran/progres yang dapat dibatalkan juga dapat dipulihkan melalui tombol "Urungkan".
- Penyelesaian tugas dan check-in kebiasaan baru menampilkan aksi "Urungkan". Untuk check-in, aksi hanya ditawarkan saat catatan baru dibuat agar catatan yang sudah ada tidak terhapus tanpa sengaja.
- Toast aksi memiliki progress bar lima detik yang dijeda ketika pointer atau fokus berada di atasnya; form undo memakai CSRF dan dukungan reduced motion.
- Jalankan migration `2026_12_04_000002_add_soft_deletes_to_tasks` dan `2026_12_04_000003_add_soft_deletes_to_user_records`. Data soft-deleted lebih dari 30 hari dipurge otomatis setiap hari pukul 04.00 oleh scheduler; perintah manualnya `php artisan tasks:purge-deleted`.
- Kategori global admin juga bisa diurungkan; penghapusan permanen kategori setelah 30 hari melepas tautan kategori dari tugas tanpa menghapus tugasnya. Saat akun dihapus permanen, kategori milik akun tetap dibersihkan permanen.
- Verifikasi Tahap 3: `php artisan test` lulus (375 tes, 2.563 assertions), `npm run build`, `npm run check:bundle`, `vendor/bin/pint --test`, dan `git diff --check`.

## Tahap 4 Daily Schedule: Dashboard Ringkas

- Dashboard memprioritaskan bagian "Hari ini"; kebiasaan yang belum selesai diurutkan lebih dulu, lalu tugas hari ini dan tugas terlambat yang digabung tanpa duplikasi. Tab Kalender dan Perlu perhatian serta preferensi section pengguna tetap dipertahankan.
- Bagian Minggu Ini dan Ringkasan kini memakai `<details>` yang dapat diakses keyboard. Status buka/tutup disimpan di `localStorage` dengan kunci terpisah per pengguna; tanpa JavaScript, panel tetap dapat dibuka.
- View dashboard dipecah ke `resources/views/user/partials/dashboard/`. Onboarding dipindah ke Ringkasan, hero dipadatkan, empty state memakai ikon Konsep B, dan data finance/target/agenda hanya dimuat saat section terkait ditampilkan.
- `agendaByDay` yang tidak digunakan dihapus dari proses dashboard; daftar tugas tetap memakai eager loading kategori/status. Urutan tanggal pada data `todayTasks` tidak berubah, sementara daftar fokus memakai `todayFocusTasks`.
- Verifikasi Tahap 4: `php artisan test` lulus (376 tes, 2.577 assertions), build dan batas bundle lulus (JS 44,72 KB gzip / 50 KB; CSS 28,94 KB gzip / 36 KB), Pint dan `git diff --check` lulus.
- Simulasi browser terautentikasi pada viewport 360×640 memverifikasi judul "Hari ini" terlihat (batas bawah sekitar 507 px dari tinggi 640 px); perangkat HP fisik belum diuji.

## Tahap 1 Daily Schedule: Ikon dan Kontras

### Inventaris ikon

| Lokasi | Ikon sebelum | Pengganti |
|---|---|---|
| Dashboard, tugas, kebiasaan, target, kalender, keuangan, dan pencarian (`resources/views/user/**`) | Komponen ikon konsep/item lama dan SVG ikon transaksi | `<x-icon>` dengan alias ikon Konsep B, ikon item otomatis/manual, dan simbol aksi |
| Navigasi pengguna/admin, FAB, header, dan aksi bersama (`resources/views/layouts/**`, `resources/views/components/**`) | SVG sprite terpisah dan ikon generik | `<x-icon>`; simbol didaftarkan satu kali melalui `<x-icon-sprite>` |
| Autentikasi dan profil (`resources/views/auth/**`, `resources/views/profile/**`) | SVG password mentah dan simbol teks pada checklist | `<x-icon>`; checklist memakai simbol lingkaran/centang yang diperbarui JavaScript |
| Landing page dan styleguide (`resources/views/welcome.blade.php`, `resources/views/styleguide.blade.php`) | SVG sprite langsung, tanda plus/centang dan kilau teks | `<x-icon>` untuk ikon UI; maskot tetap berupa artwork khusus |
| Toast dan aksi dinamis (`resources/js/shared-actions.js`, `resources/js/toast.js`) | Referensi ikon dari sprite lama | Referensi simbol yang sama pada sprite Konsep B |

Komponen lama `concept-icon` dan `item-icon` serta sprite item terpisah sudah dihapus setelah pemanggil dialihkan. Logo aplikasi, maskot khusus, dan visualisasi grafik tetap SVG khusus karena bukan ikon UI generik.

### Hasil kontras token

Rasio diukur memakai luminansi relatif WCAG; teks normal lulus mulai 4.5:1 dan batas/ikon UI mulai 3:1.

| Kombinasi teks / latar | Terang | Gelap | Hasil |
|---|---:|---:|---|
| Ink / surface | 15.95:1 | 14.19:1 | Lulus |
| Muted / surface | 6.42:1 | 9.07:1 | Lulus |
| Primary / surface | 6.55:1 | 7.50:1 | Lulus |
| Success / success-soft | 4.80:1 | 8.14:1 | Lulus |
| Warning / warning-soft | 5.31:1 | 8.26:1 | Lulus |
| Danger / danger-soft | 4.77:1 | 7.09:1 | Lulus |
| Info / info-soft | 5.50:1 | 8.12:1 | Lulus |
| Teks tombol putih / warna primary, success, danger | 6.55:1 / 5.30:1 / 5.52:1 | 8.24:1 / 9.62:1 / 8.94:1 | Lulus |
| Border kontrol / surface | 3.49:1 | 4.73:1 | Lulus |
| Teks putih / gradasi hero, aksi, aksi-hover, banner (nilai minimum) | 5.28:1, 5.28:1, 6.55:1, 5.84:1 | 8.41:1, 5.28:1, 7.13:1, 7.96:1 | Lulus |

Tes otomatis terkait: `tests/Feature/IconComponentTest.php` dan `tests/Feature/DesignTokenContrastTest.php`.
Verifikasi tahap ini: 63 tes terkait lulus (415 assertions), `npm run build`, `npm run check:bundle`, `vendor/bin/pint --test`, dan kompilasi seluruh Blade berhasil.

## Tahap 2 Daily Schedule: Skeleton dan Loading

- Komponen `x-skeleton` memakai warna pastel `bg-primary-100`; komponen reusable `x-skeleton.text-line`, `x-skeleton.card`, dan `x-skeleton.list-item` menyusun placeholder yang sama tanpa duplikasi markup.
- `x-skeleton.navigation` menampilkan placeholder yang sesuai untuk dashboard, tugas, kebiasaan, keuangan, dan pencarian saat navigasi internal atau pengiriman form GET. Konten aktual tetap server-rendered; skeleton menutup jeda navigasi, bukan mengganti pemuatan data atau menambah fetch.
- Animasi pulse dimatikan saat `prefers-reduced-motion: reduce`. Navigasi lama tetap menampilkan garis progres di atas; konten lama diganti lapisan skeleton agar tidak sekadar redup.
- Tombol submit sudah dikunci dan dinonaktifkan selama submit melalui `resources/js/forms.js`, dengan spinner CSS. Label loading pada tombol ikon kini diumumkan lewat `aria-label` tanpa menghapus SVG, dan label asli dipulihkan bila request perlu dicoba ulang.
- Verifikasi Tahap 2: 82 tes terkait lulus (516 assertions), `npm run build`, `npm run check:bundle`, `vendor/bin/pint --test`, `git diff --check`, serta kompilasi seluruh Blade berhasil.

## Maskot hidup dan momen rayakan (2026-12-04)

- `App\Support\MascotMood` menentukan suasana maskot dashboard (happy, cheer, worried, sleepy, idle) dari kebiasaan hari ini, tugas terlambat, dan jam di zona waktu pengguna. Teks gelembung ikut berubah. Tes: `tests/Unit/MascotMoodTest.php`.
- Animasi maskot dan efek kecil (kilau, tetes keringat, bulan) murni CSS, hanya jalan bila pengguna tidak memilih gerak dikurangi.
- `resources/js/mascot.js`: maskot bereaksi langsung saat kebiasaan dicentang (membaca penghitung `[data-habit-completion-count]`, jadi tidak mengubah kode aksi optimistis). Semua kebiasaan selesai memicu konfeti besar.
- `resources/js/celebrate.js`: konfeti kanvas tanpa dependensi (sekitar 1 KB gzip). Muncul saat tombol centang kebiasaan ditekan, dan sekali per pencapaian streak 7/30/100/365 hari lewat `data-celebrate-milestone` (disimpan di localStorage).
- Keduanya diinisialisasi dari `initializeNavigation()` di `nav.js` supaya langsung terpasang; boleh dipindah ke entry JS utama bila lebih rapi.
- Kartu kebiasaan menampilkan pil "N hari beruntun, mantap!" saat streak mencapai tonggak dan hari ini sudah dicatat.

## Pratinjau dan pemilih ikon (2026-12-04)

- Form tambah/ubah kebiasaan: ikon di judul halaman langsung berubah saat judul diketik (`resources/js/item-icon-preview.js`). Aturan kata kunci diambil dari `ItemIcon::rules()` sehingga hasilnya sama dengan server. Ini sudah aktif tanpa langkah tambahan.
- Pemilih ikon manual (`user/habits/icon-picker.blade.php`): kotak "Otomatis" plus 26 ikon. Pilihan manual menang atas tebakan otomatis (`ItemIcon::resolve`), divalidasi pada `SaveHabitRequest`, dan tersimpan melalui model `Habit`.
- Jalankan `php artisan migrate` untuk menambahkan kolom `icon` nullable ke `habits` dan `tasks`; pemilih hanya tampil bila kolom tersedia.
- Tampilan daftar kebiasaan dan dashboard sudah memakai `:override="$habit->icon"`; bila kolom belum ada, nilainya null dan ikon otomatis tetap dipakai.

## Quick-add dan PWA (2026-12-04)

- `App\Support\QuickAdd::parse($kalimat)` mengubah kalimat bebas menjadi isian terstruktur: jenis (tugas, kebiasaan, transaksi), judul, tanggal (hari ini, besok, lusa, nama hari, tgl N), jam (jam 8, jam 7 malam), nominal (150rb, 5jt, 1.200.000, 12,5rb), arah transaksi (pemasukan atau pengeluaran), dan pengulangan (tiap hari, tiap senin). Berbasis aturan, tanpa AI. Tes: `tests/Unit/QuickAddTest.php`.
  - Antarmuka tersedia lewat Tambah baru > Tambah cepat: kalimat diparse untuk pratinjau, lalu formulir tugas/kebiasaan/transaksi yang sesuai dibuka dengan isian awal. Pengguna tetap memeriksa dan menyimpan lewat formulir standar.
- PWA: `public/manifest.webmanifest` dan ikon maskot di `public/icons` (192, 512, maskable, apple-touch); metadata manifest dan ikon Apple sudah dipasang lewat `layouts.partials.pwa-head` di `layouts/base`.
- Quick-add memiliki route dan layar konfirmasi yang mengisi formulir standar tugas, kebiasaan, atau transaksi; seluruh penyimpanan tetap melewati validasi yang sudah ada.

## Pencarian cepat dan antrean offline (2026-12-06)

- Pencarian cepat dapat dibuka lewat `/`, `Ctrl+K`/`⌘+K`, atau tombol pencarian. Hasil memakai route pencarian yang sudah ada, debounce 250 ms, skeleton, panah atas/bawah, Enter, Escape, dan pemulihan fokus.
- Antrean offline memakai IndexedDB per akun. Tugas, perubahan tugas, penyelesaian, check-in kebiasaan, serta tambah/ubah transaksi dapat diantrekan dari form yang sudah dibuka. Tugas dan kebiasaan sederhana juga bisa dicatat/ditandai dari halaman offline. UUID klien mencegah duplikasi pembuatan tugas/transaksi.
- Sinkronisasi memakai token CSRF yang diminta ulang dan berjalan berurutan saat online; Background Sync dipakai bila browser mendukungnya. Kegagalan tetap tersimpan dan ditampilkan agar bisa dicoba lagi. Data antrean serta snapshot kebiasaan dibersihkan saat logout.
- Detail penyimpanan, konflik, dan batasan offline: `docs/offline.md`.
- Verifikasi otomatis ditambahkan di `tests/Feature/OfflineSyncTest.php` dan alur browser offline ditambahkan di `tests/e2e/user-flows.spec.mjs`. E2E kini mencakup halaman offline, pencatatan tugas/kebiasaan saat offline, sinkronisasi setelah online, dan undo hapus tugas.
- Verifikasi akhir: `php artisan test` lulus (380 tes, 2.601 assertions); `npm run test:e2e` lulus (11 tes); `npm run check:bundle` lulus (JS 49,45/50 KB gzip, CSS 29,01/36 KB gzip); Pint dan `git diff --check` lulus.
- Lighthouse 13.7 Accessibility: Dashboard, Tugas, Kebiasaan, dan form tambah tugas masing-masing mendapat skor 100; audit nama kontrol yang terlihat tidak cocok dengan accessible name juga bersih. CLI dijalankan sementara tanpa menambah dependency proyek.
- Focus modal pencarian kini diarahkan ke input, dikembalikan ke pemicu saat ditutup, dan diuji dengan keyboard. Sisa verifikasi visual hanyalah pengujian pada perangkat HP fisik.

## Antarmuka Quick-add (2026-12-09)

- Tombol Tambah baru membuka Quick-add satu kalimat untuk tugas, kebiasaan, atau transaksi. Hasil parser ditampilkan lebih dulu, lalu mengisi formulir standar terkait agar pengguna tetap dapat memeriksa dan mengedit sebelum menyimpan.
- Tanggal mengikuti zona waktu pengguna; pola mingguan (termasuk pembedaan "tiap minggu" dari "tiap hari Minggu") dan nominal tugas dipetakan ke kolom formulir yang sesuai. Route parsing dibatasi laju permintaannya dan hasil pratinjau disimpan sementara di sesi.
- Verifikasi terpilih: 67 tes lulus (351 assertions; alur Quick-add, tugas, kebiasaan, transaksi, dan parser); Pint serta `git diff --check` lulus.

## Pengingat terjadwal (2026-12-10)

- Tugas dapat memilih pengingat push 15 menit, 30 menit, 1 jam, 1 hari, atau 1 minggu sebelum waktu mulai/jatuh tempo.
- Kebiasaan dapat mengaktifkan pengingat push yang mengikuti jam hari tertentu atau jam default kebiasaan.
- Tagihan/cicilan dapat mengaktifkan pengingat push pada jumlah hari sebelumnya yang sudah ada serta jam pengiriman pilihan.
- Scheduler `app:send-scheduled-reminders` berjalan tiap menit dan mencatat pengiriman pada `reminder_deliveries` supaya satu kejadian tidak dikirim berulang.
- Notifikasi mendukung aksi "Tunda 15 menit"; tautan penundaan bersifat sementara dan tersambung ke akun pemilik pengingat.
- Verifikasi terpilih: migrasi berhasil dijalankan, tes fitur pengingat lulus, build produksi lulus, dan PHP Blade berhasil dikompilasi.

## Ringkasan mingguan pribadi (2026-12-10)

- Pengaturan menyediakan hari dan jam pengiriman ringkasan mingguan.
- Ringkasan menghitung minggu sebelumnya berdasarkan awal minggu akun: tugas selesai, tugas yang melewati jadwal periode itu, catatan kebiasaan, pemasukan/pengeluaran, serta progres target aktif.
- Dashboard menampilkan kartu ringkasan mingguan di bagian Ringkasan; nominal keuangan tetap mengikuti pilihan privasi pengguna.
- Email dan push dapat dikirim pada hari/jam pilihan, dengan pencatatan tanggal pengiriman agar tidak dikirim dua kali pada hari yang sama.
- Scheduler `app:send-weekly-summary` berjalan tiap menit.
- Migrasi dan tes agregasi/pengaturan/pengiriman telah ditambahkan.

## Transaksi berulang (2026-12-10)

- Halaman Keuangan memiliki tab Berulang untuk mengelola pola pemasukan, pengeluaran, atau transfer berkala.
- Template mendukung frekuensi harian, mingguan, dan bulanan dengan interval 1–12 serta tanggal mulai/selesai.
- Pengingat pencatatan dijalankan otomatis oleh `app:generate-recurring-transactions` setiap menit dan mencegah duplikasi transaksi pada tanggal kejadian.
- Template dapat diubah, dinonaktifkan, diaktifkan kembali, atau dihapus setelah dinonaktifkan.
- Migrasi, penyimpanan, pembangkitan transaksi jatuh tempo, dan penghentian saat tanggal selesai telah diuji.

## Sampah tugas (2026-12-11)

- Halaman Sampah dapat dibuka dari daftar tugas saat ada tugas terhapus dan menampilkan tugas yang masih tersimpan dalam masa pemulihan 30 hari.
- Setiap tugas dapat dipulihkan satu per satu; item dan pemulihan tetap dibatasi pada akun pemilik.
- Halaman menampilkan waktu penghapusan dan tanggal akhir penyimpanan, serta menyediakan status kosong dan navigasi kembali ke daftar tugas.

## Progres target kebiasaan mingguan (2026-12-11)

- Kebiasaan dengan target mingguan menampilkan jumlah selesai minggu ini, sisa jumlah yang dibutuhkan, dan bilah progres.
- Perhitungan mengikuti awal minggu pilihan akun, mengabaikan catatan berstatus dilewati dan tanggal setelah hari ini, serta memperhitungkan tanggal mulai kebiasaan.
- Kebiasaan harian dan hari tertentu tetap memakai tampilan sebelumnya tanpa indikator tambahan.
