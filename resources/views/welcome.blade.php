@extends('layouts.base')

@section('document-title', 'Jadwal Harian — Atur hari dengan lebih tenang')
@section('body-class', 'concept-home')
@section('extra-assets')
    @vite(['resources/css/pages/home.css'])
@endsection
@section('body')
    <x-concept-b-sprite />
    <div data-network-banner role="status" aria-live="polite" hidden class="fixed inset-x-0 top-0 z-[60] bg-warning px-4 py-2 text-center text-sm font-semibold text-ink">
        {{ __('ui.feedback.offline') }}
    </div>
    <x-feedback-host />
    <header class="home-header">
        <a href="{{ route('home') }}" class="home-brand" aria-label="Jadwal Harian, beranda">
            <span class="home-brand-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#cl" /></svg></span>
            <span>Jadwal Harian</span>
        </a>
        <nav class="home-nav" aria-label="Akun">
            @auth
                <a href="{{ route('user.dashboard') }}" class="home-button home-button-primary"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#home" /></svg>Buka beranda</a>
            @else
                <a href="#fitur" class="home-login"><span>Fitur</span></a>
                <a href="{{ route('login') }}" class="home-login"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#us" /></svg><span>Masuk</span></a>
                @if (config('auth.registration_enabled'))
                    <a href="{{ route('register') }}" class="home-button home-button-primary"><span class="home-plus" aria-hidden="true">+</span>Daftar gratis</a>
                @endif
            @endauth
        </nav>
    </header>

    <main id="main-content" tabindex="-1">
        <section class="home-hero" aria-labelledby="home-title">
            <div class="hero-copy-card">
                <svg class="home-spark" viewBox="0 0 24 24" aria-hidden="true"><use href="#spark" /></svg>
                <p class="home-kicker"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#cl" /></svg>Rencana harian yang lebih tertata</p>
                <h1 id="home-title">Rencanakan hari,<br>jalani dengan tenang.</h1>
                <p class="home-description">Tugas, kebiasaan, agenda, dan catatan uangmu—tertata dalam satu tempat. Mulai dari satu hal kecil, sisanya bisa menyusul.</p>
                <div class="home-actions">
                    @guest
                        @if (config('auth.registration_enabled'))
                            <a href="{{ route('register') }}" class="home-button home-button-primary"><span class="home-plus" aria-hidden="true">+</span>Mulai sekarang</a>
                        @endif
                        <a href="{{ route('login') }}" class="home-button home-button-secondary"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#us" /></svg>Masuk ke akun</a>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="home-button home-button-primary"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#home" /></svg>Lihat jadwalku</a>
                    @endguest
                </div>
                <p class="home-privacy"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#lk" /></svg>Jadwalmu hanya bisa dilihat oleh akunmu.</p>
                <svg class="home-mascot" viewBox="0 0 110 100" aria-hidden="true"><use href="#mascot" /></svg>
            </div>

            <aside class="agenda-card" aria-label="Contoh tampilan agenda">
                <div class="agenda-heading">
                    <div><p class="home-script">Intip rencanamu</p><h2>Hari yang terencana</h2></div>
                    <span class="today-badge">Hari ini</span>
                </div>
                <ol class="agenda-list">
                    <li><time>09.00</time><span class="agenda-icon agenda-green"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#tk" /></svg></span><div><h3>Tinjau rencana hari ini</h3><p>Mulai dengan melihat rencana</p></div></li>
                    <li><time>13.00</time><span class="agenda-icon agenda-yellow"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#cl" /></svg></span><div><h3>Kerjakan satu hal penting</h3><p>Atur waktu agar agenda tetap realistis</p></div></li>
                    <li><time>16.30</time><span class="agenda-icon agenda-pink"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#wl" /></svg></span><div><h3>Periksa tugas berikutnya</h3><p>Satu langkah kecil tetap berarti</p></div></li>
                </ol>
                <span class="agenda-sticker" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#fl" /></svg></span>
            </aside>
        </section>

        <section id="fitur" class="home-features" aria-label="Yang bisa kamu atur">
            <article class="feature-card feature-green"><span class="feature-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#tk" /></svg></span><h2>Tugas lebih jelas</h2><p>Catat yang penting, atur waktunya, lalu selesaikan satu per satu.</p></article>
            <article class="feature-card feature-pink"><span class="feature-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#fl" /></svg></span><h2>Kebiasaan baik</h2><p>Bangun rutinitas kecil dan rayakan progres yang kamu capai.</p></article>
            <article class="feature-card feature-blue"><span class="feature-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#cl" /></svg></span><h2>Agenda tertata</h2><p>Atur waktu dengan tenang dan lihat rencanamu dalam satu kalender.</p></article>
            <article class="feature-card feature-yellow"><span class="feature-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#wl" /></svg></span><h2>Keuangan terpantau</h2><p>Kelola dompet dan anggaran, lalu catat transaksi manual atau dari scan struk.</p></article>
            <article class="feature-card feature-pink"><span class="feature-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#trophy" /></svg></span><h2>Target bertahap</h2><p>Pantau progres tujuan kecil maupun target tabungan dengan langkah yang jelas.</p></article>
            <article class="feature-card feature-green"><span class="feature-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#bk" /></svg></span><h2>Laporan sederhana</h2><p>Lihat tren pemasukan, pengeluaran, dan kategori untuk memahami pola bulananmu.</p></article>
        </section>
        <section class="home-preview" aria-labelledby="preview-title">
            <div class="home-preview-copy">
                <p class="home-script">Semuanya dalam satu tempat</p>
                <h2 id="preview-title">Rencana yang terlihat, terasa lebih ringan.</h2>
                <p>Dashboard ringkas membantumu melihat tugas, progres, dan catatan uang tanpa memenuhi layar.</p>
            </div>
            <div class="preview-window" role="region" aria-label="Pratinjau dashboard Jadwal Harian">
                <header class="preview-topbar">
                    <span class="preview-brand"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#cl" /></svg>Jadwal Harian</span>
                    <span class="preview-avatar" aria-hidden="true">D</span>
                </header>
                <div class="preview-content">
                    <div class="preview-greeting"><span>Hari ini</span><strong>Rencana kecil, progres nyata.</strong></div>
                    <div class="preview-summary-grid">
                        <article><span>Tugas selesai</span><strong>3 dari 5</strong><i><b style="width:60%"></b></i></article>
                        <article><span>Kebiasaan</span><strong>2 hari beruntun</strong><i><b style="width:72%"></b></i></article>
                    </div>
                    <div class="preview-task"><span class="preview-check" aria-hidden="true">✓</span><span><strong>Tinjau rencana hari ini</strong><small>09.00 · Tugas</small></span><span class="preview-pill">Selesai</span></div>
                    <div class="preview-task"><span class="preview-dot" aria-hidden="true"></span><span><strong>Catat pengeluaran makan</strong><small>Keuangan · Hari ini</small></span><span class="preview-amount">Rp 35.000</span></div>
                </div>
            </div>
        </section>
    </main>

    <footer class="home-footer">
        <div class="footer-invite">
            <span class="footer-ticket footer-ticket-left" aria-hidden="true">SIAP?</span>
            <div class="footer-invite-copy">
                <span class="footer-invite-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#fl" /></svg></span>
                <div>
                    <p class="footer-invite-message"><span class="home-script">Pelan-pelan juga sampai</span> Satu langkah kecil bisa bikin harimu lebih tertata.</p>
                </div>
            </div>
            @guest
                <a href="{{ route('register') }}" class="home-button home-button-primary footer-cta"><span class="home-plus" aria-hidden="true">+</span>Mulai gratis</a>
            @else
                <a href="{{ route('user.dashboard') }}" class="home-button home-button-primary footer-cta">Lihat jadwalku</a>
            @endguest
            <span class="footer-ticket footer-ticket-right" aria-hidden="true">MULAI!</span>
        </div>
        <div class="footer-divider" aria-hidden="true">
            <span class="footer-divider-line"></span>
            <span class="footer-divider-label">ATUR HARI, BUKAN KEKHAWATIRAN</span>
            <span class="footer-divider-line"></span>
        </div>
        <div class="footer-bottom">
            <div class="footer-bottom-left">
                <div class="footer-brand-row">
                    <a href="{{ route('home') }}" class="footer-brand"><span class="footer-brand-icon"><svg viewBox="0 0 48 48" aria-hidden="true"><use href="#cl" /></svg></span>Jadwal Harian</a>
                    <span class="footer-live-badge"><span aria-hidden="true"></span> Teman harianmu</span>
                </div>
                <p class="footer-note">Rencana yang jelas, satu hari pada satu waktu.</p>
                <p class="footer-quote">“Hari yang tenang dimulai dari rencana kecil.”</p>
                <div class="footer-topics" aria-label="Ruang yang bisa diatur">
                    <span>Tugas</span><span>Kebiasaan</span><span>Agenda</span><span>Keuangan</span>
                </div>
            </div>
            <div class="footer-bottom-right">
                <div class="footer-nav-group">
                    <span class="footer-nav-label">Jelajahi</span>
                    <nav class="footer-links" aria-label="Tautan akun">
                        <a href="#fitur">Fitur</a>
                        @auth
                            <a href="{{ route('user.dashboard') }}">Berandaku</a>
                        @else
                            <a href="{{ route('login') }}">Masuk</a>
                            @if (config('auth.registration_enabled'))
                    <a href="{{ route('register') }}">Daftar gratis</a>
                @endif
                        @endauth
                    </nav>
                </div>
                <div class="footer-meta">
                    <span class="footer-copy">&copy; {{ now()->year }} Jadwal Harian</span>
                    <span class="footer-made">Dibuat untuk hari yang lebih ringan <span aria-hidden="true">✦</span></span>
                </div>
            </div>
        </div>
    </footer>
@endsection
