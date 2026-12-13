@extends('layouts.public-info')

@section('document-title', 'Kontak · Jadwal Harian')
@section('meta-description', 'Hubungi dukungan Jadwal Harian untuk pertanyaan atau bantuan.')
@section('page-eyebrow', 'Kami siap membantu')
@section('page-title', 'Kontak')
@section('page-lead', 'Ada pertanyaan atau menemukan masalah? Hubungi kami melalui email.')

@section('document-content')
    <section>
        <h2>Dukungan pengguna</h2>
        <p>Untuk bantuan penggunaan, pertanyaan privasi, atau melaporkan masalah, kirim email ke:</p>
        <p class="public-contact-email"><a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a></p>
        <p>Ceritakan halaman dan langkah yang kamu lakukan. Jangan kirim kata sandi, kode verifikasi, atau informasi keuangan sensitif.</p>
    </section>
@endsection
