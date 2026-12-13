@extends('layouts.public-info')

@section('document-title', 'Kebijakan Privasi · Jadwal Harian')
@section('meta-description', 'Penjelasan tentang data yang digunakan dan pilihan privasi di Jadwal Harian.')
@section('page-eyebrow', 'Privasi & data')
@section('page-title', 'Kebijakan Privasi')
@section('page-lead', 'Terakhir diperbarui: 13 Desember 2026. Kebijakan ini menjelaskan data yang diproses saat kamu menggunakan Jadwal Harian.')

@section('document-content')
    <section>
        <h2>Data yang kami gunakan</h2>
        <p>Untuk membuat dan menjaga akun, aplikasi memproses nama, alamat email, kata sandi dalam bentuk hash, pengaturan akun, dan foto profil jika kamu menambahkannya.</p>
        <p>Catatan yang kamu masukkan dapat mencakup tugas, jadwal, kebiasaan, target, dompet, transaksi, anggaran, tagihan, utang-piutang, dan catatan terkait. Jika kamu mengaktifkan notifikasi push, aplikasi juga menyimpan langganan perangkat yang diperlukan untuk mengirim notifikasi.</p>
        <p>Untuk keamanan dan operasional, aplikasi dapat mencatat informasi teknis seperti alamat IP atau browser pada peristiwa tertentu, misalnya saat penghapusan akun atau tindakan admin.</p>
        <p>Aplikasi menggunakan cookie sesi yang diperlukan untuk menjaga login dan keamanan permintaan. Cookie ini bukan untuk iklan.</p>
    </section>

    <section>
        <h2>Bagaimana data digunakan</h2>
        <ul>
            <li>Menyediakan fitur akun, jadwal, kebiasaan, target, dan pencatatan keuangan.</li>
            <li>Mengirim email atau notifikasi yang kamu aktifkan, seperti ringkasan dan pengingat.</li>
            <li>Memproses permintaan ekspor, pengelolaan akun, keamanan, dan dukungan pengguna.</li>
            <li>Menjaga layanan serta membuat cadangan bila fitur dan konfigurasi cadangan diaktifkan oleh operator.</li>
        </ul>
        <p>Data tidak dijual untuk iklan. Infrastruktur hosting dan penyedia email atau push yang dikonfigurasi untuk menjalankan layanan dapat memproses data yang diperlukan. Salinan cadangan offsite juga dapat memakai penyimpanan S3 jika operator mengaktifkannya.</p>
    </section>

    <section>
        <h2>Pemindaian struk dan penggunaan offline</h2>
        <p>Pemindaian struk menggunakan OCR yang berjalan di browser pada perangkatmu; foto struk tidak dikirim ke server untuk proses OCR. Hasil pembacaan tetap perlu kamu periksa sebelum menyimpan transaksi.</p>
        <p>Jika memakai fitur offline, beberapa data dan perubahan sementara disimpan di penyimpanan browser perangkat sampai tersinkron atau kamu keluar. Hindari memakai fitur ini pada perangkat bersama dan pastikan sinkronisasi selesai.</p>
    </section>

    <section>
        <h2>Penyimpanan, ekspor, dan penghapusan</h2>
        <p>Data akun disimpan di server aplikasi. Catatan yang kamu hapus melalui fitur sampah dapat dipulihkan selama masa penyimpanan, lalu dihapus permanen setelah 30 hari. Salinan cadangan dan log operasional dapat mengikuti masa retensi tersendiri sesuai konfigurasi server.</p>
        <p>Kamu dapat mengubah data profil, mengunduh ekspor CSV untuk transaksi, tugas, kebiasaan, dan catatan kebiasaan, serta menghapus akun dari halaman Profil. Penghapusan akun bersifat permanen. Sebaiknya ekspor data yang ingin disimpan sebelum menghapus akun.</p>
    </section>

    <section>
        <h2>Pilihan dan permintaan</h2>
        <p>Kamu dapat mengatur email ringkasan, notifikasi push, privasi nominal, dan informasi dashboard melalui Pengaturan. Untuk pertanyaan privasi atau permintaan terkait data, hubungi <a href="{{ route('public.contact') }}">Kontak</a>.</p>
    </section>
@endsection
