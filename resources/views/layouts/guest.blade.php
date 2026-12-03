@extends('layouts.base')

@section('title', 'Akun')
@section('body-class', 'concept-login-body')
@section('extra-assets')
    @vite(['resources/css/pages/login.css'])
@endsection
@section('body')
    <div data-network-banner role="status" aria-live="polite" hidden class="fixed inset-x-0 top-0 z-[60] bg-warning px-4 py-2 text-center text-sm font-semibold text-ink">
        {{ __('ui.feedback.offline') }}
    </div>
    <x-concept-b-sprite />
    <div class="concept-login-shell">
        <section class="desktop-panel" aria-label="Jadwal Harian">
            <svg class="hero-mascot stk bobf" viewBox="0 0 110 100" aria-hidden="true"><use href="#mascot" /></svg>
            <svg class="hero-spark stk" viewBox="0 0 24 24" aria-hidden="true"><use href="#spark" /></svg>
            <p class="k">Jadwal Harian</p>
            @if (request()->routeIs('register'))
                <p class="desktop-title">Hari baru,<br>rencana baru!</p>
                <p class="desktop-copy">Buat ruang untuk semua yang ingin kamu capai, satu langkah kecil setiap hari.</p>
            @elseif (request()->routeIs('login'))
                <p class="desktop-title">Rencanakan hari,<br>jalani dengan tenang.</p>
                <p class="desktop-copy">Tugas, kebiasaan, agenda, dan catatan uangmu—tertata dalam satu tempat.</p>
            @else
                <p class="desktop-title">Akunmu,<br>tetap aman.</p>
                <p class="desktop-copy">Atur ulang akses dengan aman agar kamu bisa kembali ke rencana harianmu.</p>
            @endif
            <div class="quick" aria-label="Fitur yang tersedia">
                <div class="q"><span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#tk" /></svg></span>Tugas</div>
                <div class="q"><span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#fl" /></svg></span>Kebiasaan</div>
                <div class="q"><span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#wl" /></svg></span>Uang</div>
                <div class="q"><span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#cl" /></svg></span>Jadwal</div>
            </div>
            <p class="desktop-note">{{ request()->routeIs('register') ? 'Mulai dari hari ini. Besok, kamu akan berterima kasih.' : 'Mulai dari satu hal kecil. Sisanya bisa menyusul.' }}</p>
        </section>
        <main id="main-content" tabindex="-1" class="ph">
            <div class="in {{ request()->routeIs('login') ? 'login-page' : '' }}">
                <x-feedback-host />
                <a class="auth-home-link" href="{{ route('home') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3.5 10 8.5-7 8.5 7M5.5 9v11h13V9M9.5 20v-6h5v6" /></svg>
                    Kembali ke beranda
                </a>
                {{ $slot }}
            </div>
        </main>
    </div>
@endsection
