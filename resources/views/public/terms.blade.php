@extends('layouts.public-info')

@section('document-title', 'Syarat Penggunaan · Jadwal Harian')
@section('meta-description', 'Syarat dasar penggunaan layanan Jadwal Harian.')
@section('page-eyebrow', 'Aturan penggunaan')
@section('page-title', 'Syarat Penggunaan')
@section('page-lead', 'Terakhir diperbarui: 13 Desember 2026. Dengan menggunakan Jadwal Harian, kamu menyetujui ketentuan berikut.')

@section('document-content')
    <section>
        <h2>Akun dan tanggung jawab</h2>
        <p>Berikan informasi akun yang benar dan jaga kerahasiaan kata sandimu. Aktivitas yang dilakukan melalui akunmu menjadi tanggung jawabmu. Hubungi kami jika kamu menduga akun digunakan tanpa izin.</p>
        <p>Gunakan layanan sesuai hukum dan jangan mencoba mengganggu, mengakses tanpa izin, atau menyalahgunakan akun maupun data pengguna lain.</p>
    </section>

    <section>
        <h2>Catatan dan informasi keuangan</h2>
        <p>Jadwal Harian adalah alat pencatatan dan pengelolaan pribadi, bukan layanan bank, penasihat keuangan, atau sumber nasihat profesional. Data transaksi dimasukkan oleh pengguna; aplikasi tidak menghubungkan rekening bank. Hasil OCR dapat keliru, jadi periksa kembali sebelum menyimpan.</p>
        <p>Kamu bertanggung jawab atas ketepatan catatan dan keputusan yang dibuat berdasarkan catatan tersebut. Simpan salinan data penting melalui fitur ekspor.</p>
    </section>

    <section>
        <h2>Ketersediaan dan perubahan layanan</h2>
        <p>Kami berupaya menjaga layanan tetap tersedia, tetapi pemeliharaan, gangguan jaringan, atau masalah penyedia infrastruktur dapat menyebabkan layanan sementara tidak bisa digunakan. Beberapa fitur seperti push notification dan sinkronisasi offline bergantung pada browser, izin perangkat, koneksi, dan konfigurasi layanan.</p>
        <p>Fitur dapat diperbarui atau dihentikan untuk menjaga keamanan dan keberlangsungan layanan. Kami akan berusaha memberi informasi yang wajar jika perubahan berdampak penting pada penggunaan.</p>
    </section>

    <section>
        <h2>Penghentian penggunaan</h2>
        <p>Kamu dapat berhenti menggunakan layanan dan menghapus akun dari halaman Profil. Penghapusan akun tidak dapat dibatalkan. Data yang telah diekspor tetap menjadi tanggung jawabmu.</p>
    </section>

    <section>
        <h2>Pertanyaan</h2>
        <p>Jika ada pertanyaan tentang syarat ini, silakan hubungi kami melalui halaman <a href="{{ route('public.contact') }}">Kontak</a>.</p>
    </section>
@endsection
