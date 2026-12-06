# Mode offline

## Yang bisa dilakukan

- Halaman yang dibuka saat koneksi putus menampilkan halaman offline, bukan halaman error browser.
- Dari halaman offline, pengguna yang sebelumnya masuk di perangkat itu dapat menyimpan tugas sederhana dan menandai kebiasaan hari ini yang terakhir dimuat.
- Form tugas, perubahan tugas, penyelesaian tugas, check-in kebiasaan, serta tambah/ubah transaksi yang sudah terbuka juga dapat dimasukkan ke antrean saat offline. Lampiran tidak masuk antrean.
- Antrean dikirim berurutan saat halaman kembali online. Jika Background Sync tersedia, browser juga diminta menjalankan antrean di latar belakang.

## Penyimpanan dan keamanan

Antrean dan snapshot kebiasaan disimpan di IndexedDB pada perangkat, dipisahkan berdasarkan ID akun. Isi form—termasuk nominal transaksi—berada di penyimpanan browser sampai berhasil tersinkron atau pengguna keluar. Data antrean dibersihkan saat logout pada perangkat tersebut; jangan gunakan mode offline di perangkat bersama.

`localStorage` hanya menyimpan ID akun terakhir untuk mengaitkan halaman offline dengan antrean yang benar. Token CSRF tidak disimpan bersama antrean: aplikasi mengambil token baru dari endpoint terautentikasi sebelum mengirim data. Endpoint token tidak boleh dicache. Data offline tidak dikirim jika akun yang aktif berbeda dengan pemilik antrean.

UUID klien dan indeks unik per pengguna mencegah pembuatan tugas/transaksi ganda ketika respons pertama hilang lalu permintaan dikirim ulang. Check-in menggunakan pasangan kebiasaan/tanggal yang sudah unik; penyelesaian tugas dan perubahan data aman untuk dikirim ulang. Pengiriman dilakukan berurutan. Jika server menolak perubahan, item tetap ada di IndexedDB, status gagal ditampilkan, dan pengguna dapat mencoba lagi.

Untuk perubahan bersamaan dari perangkat lain, server menerapkan perubahan offline saat sinkronisasi; perubahan yang dikirim paling akhir menjadi nilai terakhir pada field yang sama. Tidak ada penggabungan otomatis. Periksa kembali data setelah menyinkronkan jika catatan yang sama diubah dari beberapa perangkat.

## Memasang dan mengecek

1. Jalankan `php artisan migrate` untuk menambahkan UUID idempotensi pada tugas dan transaksi.
2. Jalankan `npm run build`, lalu akses aplikasi melalui HTTPS atau `localhost` agar Service Worker aktif.
3. Masuk dan buka halaman Dashboard serta Kebiasaan setidaknya sekali agar snapshot kebiasaan hari ini tersedia.
4. Di DevTools, pilih **Network → Offline**. Buka ulang `/dashboard` untuk halaman offline, lalu simpan tugas dan tandai kebiasaan.
5. Kembali ke **Online**. Pastikan indikator menunjukkan proses sinkronisasi dan catatan muncul di server.
6. Untuk menguji keamanan, logout sebelum mencoba akun lain; antrean lokal akun sebelumnya harus dibersihkan.

## Batasan saat ini

Halaman privat penuh dan riwayat transaksi tidak dicache untuk dibaca offline. Halaman offline hanya menyediakan pembuatan tugas sederhana serta check-in dari snapshot kebiasaan terakhir; form transaksi perlu sudah dibuka sebelum koneksi putus. Item dengan lampiran juga harus dikirim saat online.
