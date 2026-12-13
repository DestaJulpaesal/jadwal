@extends('layouts.base')

@section('body-class', 'concept-home public-info-page')

@section('extra-assets')
    @vite(['resources/css/pages/home.css', 'resources/css/pages/public-info.css'])
@endsection

@section('body')
    <x-icon-sprite />
    <header class="home-header">
        <a href="{{ route('home') }}" class="home-brand" aria-label="Jadwal Harian, beranda">
            <span class="home-brand-icon"><x-icon name="cl" class="" /></span>
            <span>Jadwal Harian</span>
        </a>
        <nav class="home-nav" aria-label="Navigasi publik">
            <a href="{{ route('home') }}" class="home-login">Beranda</a>
            <a href="{{ route('public.help') }}" class="home-login">Bantuan</a>
            @auth
                <a href="{{ route('user.dashboard') }}" class="home-button home-button-primary">Buka aplikasi</a>
            @else
                <a href="{{ route('login') }}" class="home-login">Masuk</a>
                @if (config('auth.registration_enabled'))
                    <a href="{{ route('register') }}" class="home-button home-button-primary">Daftar gratis</a>
                @endif
            @endauth
        </nav>
    </header>

    <main id="main-content" class="public-info-main" tabindex="-1">
        <article class="public-info-card">
            <p class="public-info-eyebrow">@yield('page-eyebrow', 'Jadwal Harian')</p>
            <h1>@yield('page-title')</h1>
            <p class="public-info-lead">@yield('page-lead')</p>
            <div class="public-info-content">
                @yield('document-content')
            </div>
        </article>
    </main>

    <footer class="public-info-footer">
        <nav aria-label="Tautan informasi">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('public.help') }}">Bantuan & FAQ</a>
            <a href="{{ route('public.contact') }}">Kontak</a>
            <a href="{{ route('public.privacy') }}">Kebijakan privasi</a>
            <a href="{{ route('public.terms') }}">Syarat penggunaan</a>
        </nav>
        <p>&copy; {{ now()->year }} Jadwal Harian</p>
    </footer>
@endsection
