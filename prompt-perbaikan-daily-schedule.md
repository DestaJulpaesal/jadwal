# Prompt: Perbaikan UX/UI & Kualitas Aplikasi "Daily Schedule"

> Salin seluruh isi file ini ke AI coding kamu (Claude Code, Cursor, Copilot, dll.). Jalankan **per tahap**, jangan sekaligus, supaya hasilnya bisa dicek satu per satu.

---

## 1. Peran & Konteks

Kamu adalah senior full-stack engineer dan UX engineer yang berpengalaman di Laravel dan front-end mobile-first. Kamu akan memperbaiki aplikasi web pribadi bernama **Daily Schedule** (jadwal + kebiasaan + keuangan).

## 2. Aturan Kerja (WAJIB diikuti)

1. **Baca dulu, ubah kemudian.** Sebelum mengubah apa pun, jelajahi struktur proyek (`routes/web.php`, `resources/views/**`, `resources/css`, `resources/js`, `app/Http/Controllers`, `app/Models`, `database/migrations`) dan rangkum temuan singkat.
2. **Jangan merusak yang sudah jalan.** Pertahankan route, nama field, dan perilaku yang ada kecuali memang perlu diubah. Jelaskan jika ada yang diubah.
3. **Tetap di stack yang ada.** Gunakan Blade + Tailwind + JavaScript ringan (Alpine.js boleh karena sudah umum dengan Breeze; kalau belum ada, pakai vanilla JS). **Jangan** menambah framework besar (React/Vue/Inertia) tanpa alasan kuat dan izin.
4. **Konsisten dengan desain Konsep B.** Pakai palet pastel, sudut membulat, dan gaya ikon yang sudah ada. Jangan memperkenalkan gaya visual baru.
5. **Mobile-first.** Rancang untuk lebar ±360px dulu, baru desktop.
6. **Kerjakan per tahap** (lihat bagian 4). Setelah tiap tahap: tampilkan daftar file yang diubah, cara mengetes manual, dan tunggu konfirmasi sebelum lanjut.
7. **Jangan mengarang.** Kalau ada bagian kode yang tidak ditemukan atau tidak jelas, tanyakan atau nyatakan asumsimu secara eksplisit.
8. **Tulis tes** (Pest/PHPUnit) untuk logika backend baru (misalnya undo hapus), dan jalankan `php artisan test` di akhir tiap tahap yang menyentuh backend.

---

## 3. Daftar Masalah yang Harus Diperbaiki

Berikut temuan hasil audit UX. Tiap poin berisi **masalah**, **tujuan**, **spesifikasi**, dan **kriteria selesai**.

### 3.1 Skeleton & Loading State

**Masalah:** Tidak ada skeleton atau loading state. Di HP dengan sinyal jelek, halaman tampak kosong sebentar lalu semua konten muncul sekaligus. Terasa murahan.

**Tujuan:** Halaman terasa cepat dan "hidup" saat memuat.

**Spesifikasi:**
- Buat **komponen Blade reusable** di `resources/views/components/skeleton/`, misalnya `card.blade.php`, `list-item.blade.php`, `text-line.blade.php`.
- Animasi memakai `animate-pulse` Tailwind, warna pastel selaras Konsep B (bukan abu-abu pekat).
- Terapkan skeleton pada:
  - Kartu ringkasan di **Dashboard**
  - Daftar **Tugas**, **Kebiasaan**, dan (jika sudah ada) **Keuangan**
  - Hasil **Pencarian**
- Untuk halaman yang dirender server-side, gunakan pola yang sesuai: (a) skeleton tampil saat navigasi (misalnya Alpine `x-data` + event `beforeunload`/`pageshow`, atau indikator progress), atau (b) muat bagian berat secara lazy lewat `fetch` dan tampilkan skeleton sampai data datang.
- Tombol submit harus punya **state loading**: nonaktif + spinner kecil + teks seperti "Menyimpan…" agar tidak terjadi klik ganda.
- Hormati `prefers-reduced-motion`: matikan animasi pulse bila pengguna memintanya.
- Jaga agar **tidak terjadi layout shift** (tinggi skeleton harus mirip konten asli).

**Kriteria selesai:**
- [ ] Throttle jaringan "Slow 3G" di DevTools menampilkan skeleton, bukan layar kosong.
- [ ] Tidak ada klik ganda pada form submit.
- [ ] Skeleton dipakai ulang lewat komponen, tidak disalin-tempel.

---

### 3.2 Toast "Urungkan" (Undo) setelah Aksi

**Masalah:** Tidak ada mekanisme undo di toast. Pembatalan centang kebiasaan sudah ada, tapi setelah **hapus** atau **menyelesaikan** tugas, pengguna takut salah pencet.

**Tujuan:** Ganti dialog konfirmasi yang terus bertanya dengan pola **"lakukan dulu, bisa dibatalkan"**.

**Spesifikasi:**
- Buat **sistem toast global** (komponen Blade + Alpine store atau modul JS kecil) yang mendukung: pesan, tombol aksi opsional ("Urungkan"), durasi, dan penumpukan beberapa toast.
- Contoh perilaku: setelah hapus tugas muncul toast **"Tugas dihapus. Urungkan"** selama **5 detik**, dengan indikator waktu (progress bar tipis).
- **Backend:** gunakan **soft delete** (`SoftDeletes` + kolom `deleted_at` lewat migration) untuk model yang relevan (Tugas, dan model lain yang bisa dihapus). Sediakan endpoint restore, misalnya `POST /tasks/{id}/restore`, dengan otorisasi (hanya pemilik data).
- Untuk aksi **menyelesaikan tugas**, sediakan endpoint/aksi yang mengembalikan status ke belum selesai.
- Setelah toast hilang tanpa diurungkan, data tetap soft-deleted. Sediakan opsi (command terjadwal atau catatan) untuk menghapus permanen data yang sudah lebih dari 30 hari.
- Hapus dialog `confirm()` untuk aksi yang bisa diurungkan. Dialog konfirmasi hanya dipertahankan untuk aksi yang benar-benar tidak bisa dibatalkan (misalnya hapus akun).
- Toast harus aksesibel: `role="status"` / `aria-live="polite"`, tombol "Urungkan" bisa difokus dengan keyboard.
- Seragamkan: pembatalan centang kebiasaan yang sudah ada sebaiknya memakai sistem toast yang sama.

**Kriteria selesai:**
- [ ] Hapus tugas → toast muncul → klik "Urungkan" → tugas kembali di posisi/urutan semula.
- [ ] Menyelesaikan tugas bisa diurungkan.
- [ ] Pengguna A tidak bisa me-restore data milik pengguna B (ada tes).

---

### 3.3 Dashboard Terlalu Panjang

**Masalah:** Dashboard punya 8 section dalam ±271 baris. Pengguna baru bisa kewalahan. Yang paling penting hari ini (kebiasaan belum selesai, tugas jatuh tempo) seharusnya ada di atas.

> Catatan: ini masih hipotesis dari pembacaan kode dan belum divalidasi di layar HP sungguhan. **Verifikasi dulu di viewport HP** sebelum merombak, lalu jelaskan keputusanmu.

**Tujuan:** Informasi terpenting terlihat tanpa scroll; sisanya tersedia tapi tidak mengganggu.

**Spesifikasi:**
- Audit 8 section yang ada: daftar, tandai prioritasnya (tinggi/sedang/rendah) dan usulkan urutan baru. **Tampilkan usulan itu dulu sebelum mengimplementasikan.**
- Urutan yang diusulkan: bagian **"Hari ini"** di paling atas, berisi (1) kebiasaan yang belum selesai, (2) tugas jatuh tempo hari ini/terlambat.
- Section lain dilipat (accordion/`<details>` atau Alpine collapse) atau dipindah ke **tab** (misalnya: Hari Ini · Minggu Ini · Ringkasan). Simpan status lipat/tab terakhir di `localStorage`.
- Pecah file Blade 271 baris menjadi **partial/komponen** per section (`resources/views/dashboard/partials/*`) agar mudah dipahami dan dirawat.
- Tambahkan **empty state** yang ramah (dengan ikon Konsep B) saat tidak ada tugas/kebiasaan.
- Pastikan query tidak N+1 (gunakan eager loading) dan tidak memuat data yang tidak ditampilkan.

**Kriteria selesai:**
- [ ] Di layar 360×640, bagian "Hari ini" terlihat tanpa scroll.
- [ ] File dashboard utama jauh lebih pendek dan terbagi per komponen.
- [ ] Tidak ada regresi pada data yang ditampilkan.

---

### 3.4 Pencarian & Jalan Pintas

**Masalah:** Ada pencarian global, tapi tidak ada cara cepat membukanya, dan tidak ada tombol tambah cepat di HP. Aksi yang paling sering dipakai harus bisa dicapai dengan satu sentuhan.

**Spesifikasi:**
- **Desktop:** `/` dan `Ctrl+K` / `⌘+K` membuka pencarian global (modal/command palette). `Esc` menutup. Jangan aktif saat fokus ada di input/textarea. Tampilkan petunjuk tombol pintas di UI.
- **HP:** tombol pencarian yang mudah dijangkau (di header atau bottom bar) dan **FAB (Floating Action Button) "Tambah"** di kanan bawah. FAB membuka menu cepat: Tambah Tugas · Tambah Kebiasaan · Catat Pengeluaran (sembunyikan opsi yang fiturnya belum ada).
- Target sentuh minimal **44×44px**; FAB tidak boleh menutupi konten penting dan harus menghormati safe-area (`env(safe-area-inset-bottom)`).
- Modal pencarian: fokus otomatis ke input, navigasi hasil dengan panah atas/bawah dan `Enter`, tampilkan skeleton saat mencari, dan debounce input (±250ms).
- Fokus harus dikembalikan ke elemen pemicu saat modal ditutup (focus trap + restore).

**Kriteria selesai:**
- [ ] Pencarian bisa dibuka dengan `/` dan `Ctrl+K`.
- [ ] Di HP, menambah tugas butuh maksimal 2 sentuhan dari layar mana pun.
- [ ] Semua bisa dioperasikan dengan keyboard saja.

---

### 3.5 Konsistensi Ikon

**Masalah:** Ikon Konsep B baru terpasang di Kebiasaan dan Dashboard. Daftar tugas, hasil pencarian, dan form masih memakai ikon generik, sehingga aplikasi terlihat setengah jadi.

**Spesifikasi:**
- Cari semua penggunaan ikon lama (SVG inline, emoji, atau icon font) di seluruh `resources/views`. Buat **tabel inventaris**: lokasi → ikon lama → ikon pengganti.
- Gunakan **satu sumber ikon** (sprite Konsep B yang sudah ada) lewat satu **komponen Blade**, misalnya `<x-icon name="tugas" class="w-5 h-5" />`, supaya penggantian ke depan cukup di satu tempat.
- Terapkan pada: daftar tugas, hasil pencarian, semua form (label, tombol, field), navigasi, empty state, dan toast.
- Jika ada ikon yang belum tersedia di sprite, **buat dengan gaya yang sama** (pastel, sudut membulat, ketebalan garis konsisten) dan tambahkan ke sprite. Jangan mencampur gaya.
- Ikon dekoratif memakai `aria-hidden="true"`; ikon yang berfungsi sebagai tombol tanpa teks wajib punya `aria-label` (lihat 3.7).
- Pastikan sprite di-cache dan tidak memblokir render.

**Kriteria selesai:**
- [ ] Tidak ada lagi ikon generik/campuran di seluruh halaman.
- [ ] Semua ikon dipanggil lewat satu komponen.

---

### 3.6 Mode Offline Sungguhan

**Masalah:** Saat ini hanya ada banner offline. Pengguna aplikasi pencatat harian pasti pernah mencatat di tempat tanpa sinyal, dan kehilangan catatan adalah alasan terbesar orang meninggalkan aplikasi.

**Tujuan:** Pengguna tetap bisa **membuka aplikasi dan mencatat** saat offline, dan data tersinkron otomatis saat online kembali, **tanpa data hilang**.

**Spesifikasi:**
- Jadikan aplikasi **PWA**: `manifest.webmanifest` (nama, ikon, warna tema Konsep B, `display: standalone`) dan **Service Worker**.
- **Service Worker:** cache app shell (CSS, JS, sprite ikon, font) dengan strategi *stale-while-revalidate*; halaman utama dengan *network-first* dan fallback ke halaman offline yang ramah. Beri versi cache dan bersihkan cache lama saat update.
- **Antrean offline (outbox):** simpan aksi tulis (tambah/ubah/selesaikan tugas, centang kebiasaan, catat transaksi) ke **IndexedDB** dengan ID unik klien (UUID) dan timestamp saat tidak ada koneksi.
- **Sinkronisasi:** saat `online` kembali (dan via Background Sync bila tersedia), kirim outbox berurutan. Backend harus **idempoten** (pakai `client_uuid` unik agar kiriman ulang tidak membuat data ganda).
- **Konflik:** gunakan aturan sederhana yang terdokumentasi (misalnya *last-write-wins* berdasarkan `updated_at`), dan beri tahu pengguna lewat toast bila ada yang ditolak/gagal. Data yang gagal sinkron **tidak boleh dibuang diam-diam**.
- **UI status:** ganti banner offline sederhana dengan indikator yang jelas: Online · Offline (n perubahan menunggu) · Menyinkronkan… · Gagal (coba lagi). Item yang belum tersinkron diberi penanda kecil.
- **Keamanan:** jangan menyimpan data sensitif tanpa pertimbangan; bersihkan cache dan IndexedDB saat logout. Perhatikan CSRF token (token bisa kedaluwarsa saat offline lama: tangani dengan menyegarkan token sebelum sinkron). Data harus terikat pengguna yang sedang login.
- Jelaskan di dokumen singkat (`docs/offline.md`) alur kerjanya dengan bahasa sederhana, karena pemilik proyek masih belajar.

**Kriteria selesai:**
- [ ] Mode pesawat → buka aplikasi → tambah tugas & centang kebiasaan → matikan mode pesawat → data muncul di server tanpa duplikat.
- [ ] Tutup lalu buka aplikasi saat offline tetap menampilkan halaman (bukan error browser).
- [ ] Ada tes untuk idempotensi endpoint sinkron.
- [ ] Lighthouse PWA tidak menunjukkan masalah kritis.

---

### 3.7 Aksesibilitas

**Masalah:** Baru sebagian dicek. Menu sidebar baru sudah memakai `aria-current` dan heading, tapi **kontras warna pastel** (teks abu di atas latar ungu muda) dan **label tombol berikon** belum diperiksa. Warna pastel mudah gagal kontras.

**Spesifikasi:**
- **Kontras warna:** ukur semua kombinasi teks/latar. Target **WCAG 2.1 AA**: rasio ≥ **4.5:1** untuk teks normal, ≥ **3:1** untuk teks besar dan komponen UI (border input, ikon penting). Buat **tabel hasil audit** (kombinasi → rasio → lulus/gagal).
- Untuk kombinasi yang gagal, **gelapkan warna teks** (bukan menghapus nuansa pastel latarnya) dan definisikan sebagai token di `tailwind.config.js` (misalnya `text-ink-soft`) agar konsisten.
- **Label tombol berikon:** semua tombol tanpa teks punya `aria-label` yang deskriptif ("Hapus tugas Belajar Algoritma", bukan sekadar "Hapus"). Tombol ikon harus punya area sentuh ≥ 44px.
- **Form:** setiap input punya `<label>` terkait, pesan error terhubung via `aria-describedby`, dan error dibacakan (`role="alert"`).
- **Fokus:** indikator fokus jelas (`focus-visible:ring`), urutan tab logis, ada link **"Lewati ke konten utama"**.
- **Struktur:** satu `<h1>` per halaman, hierarki heading berurutan, landmark (`<header>`, `<nav>`, `<main>`) lengkap.
- **Tidak mengandalkan warna saja:** status (selesai/terlambat/pengeluaran/pemasukan) harus disertai ikon atau teks.
- Dukung `prefers-reduced-motion` dan zoom teks sampai 200% tanpa layout rusak.
- Pastikan modal, toast, dan menu pintas (3.2, 3.4) aksesibel.

**Kriteria selesai:**
- [ ] Skor Lighthouse Accessibility ≥ 95 pada Dashboard, Tugas, Kebiasaan, dan form.
- [ ] Semua kombinasi warna teks lulus AA, dibuktikan di tabel audit.
- [ ] Seluruh alur utama bisa dijalankan hanya dengan keyboard.

---

## 4. Urutan Pengerjaan yang Disarankan

| Tahap | Pekerjaan | Alasan |
|-------|-----------|--------|
| 0 | Audit kode & rangkuman temuan (tanpa mengubah apa pun) | Menghindari asumsi keliru |
| 1 | **3.5** Komponen ikon + **3.7** token warna/kontras | Fondasi visual yang dipakai tahap lain |
| 2 | **3.1** Skeleton & loading state | Cepat dikerjakan, dampak besar |
| 3 | **3.2** Toast + undo (soft delete) | Dibutuhkan oleh pencarian & offline |
| 4 | **3.3** Restrukturisasi dashboard | Memakai komponen dari tahap 1–3 |
| 5 | **3.4** Pencarian, pintasan, FAB | Memakai toast, ikon, skeleton |
| 6 | **3.6** Mode offline (PWA + outbox) | Paling kompleks, kerjakan terakhir |
| 7 | **3.7** Audit aksesibilitas akhir + Lighthouse | Verifikasi menyeluruh |

## 5. Format Jawaban di Setiap Tahap

Setelah menyelesaikan satu tahap, balas dengan struktur berikut:

1. **Ringkasan** apa yang dikerjakan (2–4 kalimat, bahasa sederhana).
2. **Daftar file** yang dibuat/diubah, beserta fungsi tiap file.
3. **Keputusan & asumsi** yang kamu ambil (dan alasannya).
4. **Cara mengetes manual** (langkah demi langkah, termasuk cara mensimulasikan HP/sinyal jelek).
5. **Perintah yang perlu dijalankan** (`php artisan migrate`, `npm run build`, dll.).
6. **Risiko / hal yang belum selesai**, jika ada.
7. Tanya apakah boleh lanjut ke tahap berikutnya.

## 6. Hal yang Dilarang

- Jangan menambah dependensi berat tanpa izin; jelaskan alasannya bila memang perlu.
- Jangan menghapus atau menimpa migration lama; buat migration baru.
- Jangan menaruh logika bisnis di Blade; letakkan di controller/service/model.
- Jangan menyimpan token, kata sandi, atau data pribadi di `localStorage`/cache secara sembarangan.
- Jangan mengklaim sesuatu sudah dites bila belum benar-benar dijalankan.

---

**Mulai dari Tahap 0 sekarang:** jelajahi proyek, lalu berikan rangkuman struktur, daftar 8 section dashboard, inventaris ikon, dan temuan awal sebelum mengubah kode apa pun.
