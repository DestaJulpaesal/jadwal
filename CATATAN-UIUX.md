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

- `php artisan test`: 323 lulus, 2.259 assertions.
- `npm run test:e2e`: 8 lulus.
- `npm run check:bundle`: JavaScript 42,10 KB gzip (batas 50 KB); CSS aplikasi bersama 29,39 KB gzip (batas 36 KB).

## Keputusan implementasi

- Aksi per item disimpan sebagai data pada tombol pemicu, lalu ditampilkan di panel bersama untuk mengurangi DOM berulang tanpa mengubah tujuan aksi.
- Pembayaran tagihan memakai satu sheet yang diisi dari data tombol tagihan terpilih; periode pembayaran tetap ditampilkan di dalam sheet.
- Pratinjau tema hanya berlaku di halaman pengaturan sampai formulir disimpan; navigasi ulang mengembalikan tema akun yang tersimpan.
