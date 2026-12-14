@extends('layouts.base')

@section('body-class', 'user-app min-h-screen bg-canvas pt-[calc(4rem+env(safe-area-inset-top))] text-ink antialiased')
@section('body-attributes')
    data-offline-message="{{ __('ui.feedback.offline') }}"
    data-session-expired-message="{{ __('ui.login.session_expired') }}"
    data-login-again-label="{{ __('ui.feedback.login_again') }}"
    data-login-url="{{ route('login') }}"
    data-validation-message="{{ __('ui.feedback.validation_retry') }}"
    data-not-saved-message="{{ __('ui.feedback.not_saved_retry') }}"
    data-action-saved-label="{{ __('ui.feedback.action_saved') }}"
    data-action-cancelled-label="{{ __('ui.feedback.action_cancelled') }}"
    data-action-skipped-label="{{ __('ui.feedback.action_skipped') }}"
    data-habit-not-recorded-label="{{ __('ui.feedback.habit_not_recorded') }}"
    data-habit-done-label="{{ __('ui.feedback.habit_done_today') }}"
    data-habit-skipped-label="{{ __('ui.feedback.habit_skipped_today') }}"
    data-user-id="{{ auth()->id() }}"
    data-sync-token-url="{{ route('user.sync.token') }}"
@endsection

@section('body')
    <x-icon-sprite />
    <div data-network-banner role="status" aria-live="polite" hidden class="fixed inset-x-0 top-0 z-[60] bg-warning-soft px-4 py-2 text-center text-sm font-semibold text-warning">
        <span data-network-message>{{ __('ui.feedback.offline') }}</span>
        <a class="ml-2 underline" data-outbox-conflict-review hidden>Tinjau perubahan</a>
        <button type="button" class="ml-2 underline" data-outbox-retry hidden>Coba sinkron lagi</button>
        <button type="button" class="ml-2 underline" data-outbox-conflict-discard hidden>Buang versi offline</button>
    </div>
    <header class="user-header fixed inset-x-0 top-0 z-30">
        <div class="user-header-inner flex h-[calc(4rem+env(safe-area-inset-top))] items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('user.dashboard') }}" class="user-brand flex min-h-11 min-w-0 items-center gap-3" aria-label="Jadwal Harian, Beranda">
                <span class="brand-mark flex h-11 w-11 shrink-0 items-center justify-center" aria-hidden="true">
                    <x-icon name="pr" class="h-9 w-9" />
                </span>
                <span class="user-brand-text block min-w-0 truncate">Jadwal Harian</span>
            </a>
            <div class="user-header-actions flex shrink-0 items-center gap-2 sm:gap-3">
                <button type="button" class="header-action-link lg:hidden" data-search-open aria-label="Cari" title="Cari" aria-keyshortcuts="Control+K Meta+K /">
                    <x-icon name="sc" class="h-6 w-6" />
                </button>
                <a href="{{ route('user.dashboard', ['tab' => 'attention']).'#attention-heading' }}" class="notification-button" title="Perlu perhatian">
                    <span class="notification-icon-wrap">
                        <x-icon name="bl" class="h-8 w-8" />
                    </span>
                    <span class="sr-only">Buka bagian Perlu perhatian.</span>
                    @if (($attentionCount ?? 0) > 0)
                        <span class="notification-badge" aria-hidden="true">{{ $attentionCount > 99 ? '99+' : $attentionCount }}</span>
                        <span class="sr-only">{{ $attentionCount }} hal perlu perhatian</span>
                    @endif
                </a>
                @php
                    $streakCount = $streakSummary['currentStreak'];
                    $profileNameParts = preg_split('/\s+/', trim(auth()->user()->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $profileInitials = collect(array_slice($profileNameParts, 0, 2))
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                    $streakLabel = match (true) {
                        $streakSummary['activeToday'] => __('ui.streak.header_active', ['count' => $streakCount]),
                        $streakCount > 0 => __('ui.streak.header_pending', ['count' => $streakCount]),
                        default => __('ui.streak.header_inactive'),
                    };
                @endphp
                <a
                    href="{{ route('user.streak') }}"
                    @class([
                        'header-action-link streak-header-link flex-col gap-0',
                        'streak-header-link--lit' => $streakSummary['activeToday'],
                        'streak-header-link--unlit' => ! $streakSummary['activeToday'],
                    ])
                    aria-label="{{ $streakCount > 99 ? '99+' : $streakCount }} · {{ $streakLabel }}"
                    title="{{ $streakLabel }}"
                    @if (request()->routeIs('user.streak')) aria-current="page" @endif
                >
                    <x-icon name="fl" @class([
                        'h-6 w-6',
                        'opacity-50' => ! $streakSummary['activeToday'],
                    ]) />
                    <span @class([
                        'flex min-h-3 items-center gap-1 text-xs font-bold leading-3 tabular-nums',
                        'text-warning' => $streakSummary['activeToday'],
                        'text-muted' => ! $streakSummary['activeToday'],
                    ]) aria-hidden="true">
                        <span data-streak-count="{{ $streakCount }}">{{ $streakCount > 99 ? '99+' : $streakCount }}</span>
                        <span @class([
                            'h-1 w-1 rounded-full',
                            'bg-warning' => $streakSummary['activeToday'],
                            'bg-muted' => ! $streakSummary['activeToday'],
                        ])></span>
                    </span>
                </a>
                <a href="{{ route('profile.edit') }}" class="profile-header-link" aria-label="Buka profil, {{ $profileInitials }}" title="Profil" @if (request()->routeIs('profile.*', 'settings.*', 'user.application')) aria-current="page" @endif>
                    <span class="profile-header-frame">
                        <x-profile-avatar :user="auth()->user()" class="h-10 w-10" />
                        <span class="profile-header-dot" aria-hidden="true"></span>
                    </span>
                </a>
            </div>
        </div>
    </header>

    <aside class="user-sidebar fixed bottom-0 left-0 top-[calc(4rem+env(safe-area-inset-top))] hidden w-64 lg:block">
        <div class="sidebar-inner flex h-full flex-col overflow-y-auto">
            <div class="sidebar-content px-5 py-6">
                @include('layouts.partials.sidebar-menu')
            </div>
            <div class="sidebar-peek" aria-hidden="true">
                <x-icon name="mascot" class="sidebar-peek-mascot" />
                <x-icon name="spark" class="sidebar-peek-spark" />
            </div>
            <div class="sidebar-profile-footer">
                <x-sidebar-profile-card :user="auth()->user()" />
            </div>
        </div>
    </aside>

    <main id="main-content" tabindex="-1" class="user-main min-h-[calc(100dvh-4rem)] px-4 py-6 pb-32 sm:px-6 sm:py-8 lg:ml-64 lg:px-8 lg:pb-10">
        <x-skeleton.navigation />
        <div @class(['mx-auto mb-6 max-w-6xl', 'hidden lg:block' => ! request()->routeIs('user.dashboard', 'user.search')])>
            <div role="search" class="global-search-wrap mx-0 w-full max-w-[420px] px-0">
                <div class="global-search-control">
                    <button id="global-search" type="button" class="global-search-input flex min-h-11 w-full items-center justify-between gap-3 text-left" data-search-open aria-keyshortcuts="Control+K Meta+K /">
                        <span class="text-muted">Cari tugas, kebiasaan, uang, target...</span>
                        <span class="inline-flex items-center gap-1 text-xs text-muted" aria-hidden="true"><kbd>/</kbd><kbd>Ctrl</kbd><kbd>K</kbd></span>
                    </button>
                </div>
            </div>
        </div>
        @include('user.partials.search-palette')
        <x-feedback-host />
        @yield('content')
    </main>

    <nav id="mobileNavigationMenu" class="mobile-nav fixed bottom-0 z-40 lg:hidden" aria-label="Navigasi utama">
        <span class="mobile-nav-shape" aria-hidden="true"></span>
        <div class="mobile-nav-grid grid grid-cols-5 items-stretch">
            <a href="{{ route('user.dashboard') }}" class="mobile-nav-link {{ request()->routeIs('user.dashboard', 'user.calendar', 'user.search') ? 'mobile-nav-link-active' : '' }}" @if (request()->routeIs('user.dashboard', 'user.calendar', 'user.search')) aria-current="page" @endif>
                <span class="mobile-nav-icon"><x-icon name="home" /></span><span>Beranda</span>
            </a>
            <a href="{{ route('user.tasks.index') }}" class="mobile-nav-link {{ request()->routeIs('user.tasks.*') ? 'mobile-nav-link-active' : '' }}" @if (request()->routeIs('user.tasks.*')) aria-current="page" @endif>
                <span class="mobile-nav-icon"><x-icon name="tk" /></span><span>Tugas</span>
            </a>
            <a href="{{ route('user.habits.index') }}" class="mobile-nav-link {{ request()->routeIs('user.habits.*', 'user.goals.*') ? 'mobile-nav-link-active' : '' }}" @if (request()->routeIs('user.habits.*', 'user.goals.*')) aria-current="page" @endif>
                <span class="mobile-nav-icon"><x-icon name="hb" /></span><span>Kebiasaan</span>
            </a>
            <a href="{{ route('user.money.index') }}" class="mobile-nav-link {{ request()->routeIs('user.money.*', 'user.obligations.*', 'user.loans.*', 'user.reports.*') ? 'mobile-nav-link-active' : '' }}" @if (request()->routeIs('user.money.*', 'user.obligations.*', 'user.loans.*', 'user.reports.*')) aria-current="page" @endif>
                <span class="mobile-nav-icon"><x-icon name="wl" /></span><span>Keuangan</span>
            </a>
            <a href="{{ route('profile.edit') }}" class="mobile-nav-link {{ request()->routeIs('profile.*', 'settings.*', 'user.application', 'admin.*') ? 'mobile-nav-link-active' : '' }}" @if (request()->routeIs('profile.*', 'settings.*', 'user.application', 'admin.*')) aria-current="page" @endif>
                <span class="mobile-nav-icon"><x-icon name="pr" /></span><span>Profil</span>
            </a>
        </div>
    </nav>

    <x-button type="button" :icon="null" class="mobile-create-button cute-fab fixed bottom-[calc(5rem+env(safe-area-inset-bottom))] right-4 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-primary-700 text-white shadow-card hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 lg:bottom-8 lg:right-8 lg:w-auto lg:rounded-lg" x-data x-on:click="$dispatch('open-modal', 'global-create')" aria-label="Tambah baru" title="Tambah baru">
        <span class="inline-flex items-center gap-2">
            <x-icon name="tambah" class="h-5 w-5" />
            <span class="hidden lg:inline">Tambah baru</span>
        </span>
    </x-button>

    <x-bottom-sheet name="global-create" title="Mau tambah apa?">
        <div class="grid gap-2 sm:grid-cols-2">
            <x-button href="{{ route('user.quick-add.index') }}" variant="secondary" class="min-h-16 justify-start gap-3 sm:col-span-2">
                <span class="cute-chip-icon tone-violet"><x-icon name="spark" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Tambah cepat</strong><span class="text-xs text-muted">Catat tugas, kebiasaan, atau uang dalam satu kalimat.</span></span>
            </x-button>
            <x-button href="{{ route('user.tasks.create') }}" variant="secondary" class="min-h-16 justify-start gap-3">
                <span class="cute-chip-icon tone-mint"><x-icon name="tk" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Tugas</strong><span class="text-xs text-muted">Catat hal yang perlu dikerjakan.</span></span>
            </x-button>
            <x-button href="{{ route('user.habits.create') }}" variant="secondary" class="min-h-16 justify-start gap-3">
                <span class="cute-chip-icon tone-orange"><x-icon name="hb" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Kebiasaan</strong><span class="text-xs text-muted">Mulai rutinitas yang ingin dijaga.</span></span>
            </x-button>
            <x-button href="{{ route('user.money.index', ['section' => 'transactions', 'create' => 'transaction']) }}" variant="secondary" class="min-h-16 justify-start gap-3">
                <span class="cute-chip-icon tone-violet"><x-icon name="wl" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Catat uang</strong><span class="text-xs text-muted">Simpan pemasukan, pengeluaran, atau transfer.</span></span>
            </x-button>
            <x-button href="{{ route('user.goals.create') }}" variant="secondary" class="min-h-16 justify-start gap-3">
                <span class="cute-chip-icon tone-sun"><x-icon name="star" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Target</strong><span class="text-xs text-muted">Tentukan hasil yang ingin dicapai.</span></span>
            </x-button>
            <x-button href="{{ route('user.obligations.index', ['create' => 'obligation']) }}" variant="secondary" class="min-h-16 justify-start gap-3">
                <span class="cute-chip-icon tone-pink"><x-icon name="rc" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Tagihan / cicilan</strong><span class="text-xs text-muted">Atur jadwal pembayaran rutin.</span></span>
            </x-button>
            <x-button href="{{ route('user.loans.index', ['create' => 'loan']) }}" variant="secondary" class="min-h-16 justify-start gap-3">
                <span class="cute-chip-icon tone-sky"><x-icon name="dt" class="h-7 w-7" /></span><span class="text-left"><strong class="block">Utang / piutang</strong><span class="text-xs text-muted">Catat kesepakatan dan pelunasannya.</span></span>
            </x-button>
        </div>
    </x-bottom-sheet>

@endsection