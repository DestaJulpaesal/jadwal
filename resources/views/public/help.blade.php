@extends('layouts.public-info')

@section('document-title', 'Bantuan & FAQ · Jadwal Harian')
@section('meta-description', 'Jawaban tentang akun, instalasi aplikasi, penggunaan offline, dan pencatatan keuangan Jadwal Harian.')
@section('page-eyebrow', 'Pusat bantuan')
@section('page-title', 'Bantuan & FAQ')
@section('page-lead', 'Jawaban singkat untuk mulai menggunakan Jadwal Harian.')

@section('document-content')
    <section>
        <h2>Apakah Jadwal Harian bisa dipasang di HP?</h2>
        <p>Bisa. Di browser yang mendukung, pilih “Pasang aplikasi” dari landing page atau menu browser. Di iPhone, buka situs lewat Safari, tekan Bagikan, lalu pilih Tambah ke Layar Utama. Instalasi memerlukan situs HTTPS.</p>
    </section>

    <section>
        <h2>Apakah aplikasi bisa dipakai offline?</h2>
        <p>Beberapa tindakan bisa disimpan sementara dan disinkronkan saat internet kembali. Dukungan offline terbatas: tidak semua halaman dan data tersedia tanpa internet. Perubahan yang gagal disinkronkan tetap ditampilkan agar bisa dicoba lagi.</p>
    </section>

    <section>
        <h2>Apakah transaksi otomatis terhubung ke rekening bank?</h2>
        <p>Tidak. Transaksi dicatat oleh pengguna secara manual atau dibantu pemindaian struk. Pemindaian OCR berjalan di browser dan hasilnya perlu diperiksa sebelum disimpan.</p>
    </section>

    <section>
        <h2>Bagaimana mengatur pengingat?</h2>
        <p>Pengingat dan ringkasan dapat diatur dari Pengaturan. Notifikasi push memerlukan izin browser dan konfigurasi push pada layanan; email memerlukan pengaturan email yang aktif.</p>
    </section>

    <section>
        <h2>Bisakah data diunduh atau akun dihapus?</h2>
        <p>Ya. Buka Profil untuk menemukan ekspor data dan penghapusan akun. Ekspor tersedia dalam CSV untuk transaksi, tugas, kebiasaan, dan catatan kebiasaan. Di Pengaturan, kamu juga bisa mengunduh dan memulihkan cadangan jadwal dalam format JSON. Pemulihan menggabungkan tugas dari cadangan tanpa menghapus tugas lain. Penghapusan akun bersifat permanen.</p>
    </section>

    <section>
        <h2>Bagaimana menghubungi tim?</h2>
        <p>Kirim pertanyaan melalui halaman <a href="{{ route('public.contact') }}">Kontak</a>. Jangan sertakan kata sandi atau informasi keuangan sensitif dalam email.</p>
    </section>
@endsection
