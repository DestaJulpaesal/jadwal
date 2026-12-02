# Modul Pemindaian Struk

## Cara kerja

- Modul pemindaian struk berada di form transaksi keuangan.
- Pemrosesan OCR berjalan sepenuhnya di browser memakai Tesseract.js.
- Foto tidak dikirim ke server dan tidak disimpan oleh modul.
- Aset OCR di-host dari aplikasi melalui `public/vendor/tesseract/`.
- Hasil hanya mengisi kembali form; pengguna tetap memeriksa dan menekan "Simpan transaksi".

## Alur kode

- `resources/js/receipt/receipt-scan.js` memuat worker, core, bahasa Indonesia, dan parser.
- `resources/js/receipt/receipt-scan-ui.js` menghubungkan pemilih foto ke kolom form.
- `resources/js/receipt/receipt-parser.js` menghasilkan nominal, tanggal, toko, alternatif, dan tingkat keyakinan.
- `resources/js/receipt/image-prep.js` menyiapkan kanvas gambar.
- `scripts/copy-ocr-assets.mjs` menyalin aset dan mengunduh `ind.traineddata` bila belum ada.

## Batasan

- Ukuran foto dibatasi 15 MB.
- Foto harus bertipe gambar.
- Hasil OCR berupa tebakan; nominal, tanggal, dan nama toko tetap harus diperiksa.
- Parser tidak menyimpan teks mentah struk.
- Worker dihentikan setelah 60 detik tidak aktif.
- Pemuatan bahasa dapat memerlukan unduhan sekitar 5 MB saat penggunaan pertama.

## Hasil uji saat ini

- 16 tes parser Node lulus pada verifikasi terbaru.
- Build Vite dan pemeriksaan bundle lulus.
- E2E sintetis pernah lulus pada CSP enforce.
- Uji struk asli belum dilakukan pada Chrome Android dan Safari iOS.
- Waktu OCR pada perangkat nyata belum diukur.

## Checklist uji perangkat nyata

Uji 5–10 struk yang berizin dipakai pemilik, tanpa menyimpan foto:

1. Chrome Android dan Safari iOS.
2. Struk terang, gelap, buram, kusut, dan potret.
3. Catat salah baca nominal total, tanggal, dan nama toko.
4. Ukur waktu pemuatan pertama dan pemindaian berikutnya.
5. Konfirmasi foto tidak muncul di jaringan, log, storage browser yang dapat diakses aplikasi, atau database.
6. Pastikan opsi hasil alternatif dapat memperbaiki salah baca nol.
7. Pastikan kegagalan OCR tetap memberi jalur pengisian manual.
