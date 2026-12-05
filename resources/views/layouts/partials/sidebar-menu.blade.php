{{--
    Menu sidebar desktop. Semua tujuan terlihat sekaligus (tanpa accordion), dikelompokkan dengan label kecil.
    Tiap tujuan punya ikon sendiri; tidak ada lagi tautan induk yang sama dengan anaknya.
--}}
@php
    $money = request()->routeIs('user.money.*');
    $section = request('section', 'overview');
    $onDashboard = request()->routeIs('user.dashboard');
    $attention = $onDashboard && request('tab') === 'attention';

    $groups = [
        'Harian' => [
            ['Hari ini', route('user.dashboard'), 'home', $onDashboard && ! $attention],
            ['Perlu perhatian', route('user.dashboard', ['tab' => 'attention']).'#attention-heading', 'bl', $attention],
            ['Kalender', route('user.calendar'), 'cl', request()->routeIs('user.calendar')],
            ['Tugas', route('user.tasks.index'), 'tk', request()->routeIs('user.tasks.*')],
            ['Kebiasaan', route('user.habits.index'), 'hb', request()->routeIs('user.habits.*')],
            ['Target', route('user.goals.index'), 'trophy', request()->routeIs('user.goals.*')],
        ],
        'Keuangan' => [
            ['Ringkasan', route('user.money.index', ['section' => 'overview']), 'ic-chart', request()->routeIs('user.money.index') && $section === 'overview'],
            ['Transaksi', route('user.money.index', ['section' => 'transactions']), 'rc', ($money && $section === 'transactions') || request()->routeIs('user.money.transactions.*')],
            ['Dompet', route('user.money.index', ['section' => 'wallets']), 'wl', request()->routeIs('user.money.index') && $section === 'wallets'],
            ['Tagihan', route('user.obligations.index'), 'bk', request()->routeIs('user.obligations.*')],
            ['Utang-piutang', route('user.loans.index'), 'us', request()->routeIs('user.loans.*')],
            ['Laporan', route('user.reports.index'), 'ic-note', request()->routeIs('user.reports.*')],
        ],
        'Akun' => array_values(array_filter([
            ['Profil', route('profile.edit'), 'pr', request()->routeIs('profile.*')],
            ['Pengaturan', route('settings.edit'), 'ic-gear', request()->routeIs('settings.*')],
            auth()->user()->isAdmin() ? ['Panel Admin', route('admin.dashboard'), 'lk', request()->routeIs('admin.*')] : null,
        ])),
    ];
@endphp

<nav aria-label="Navigasi utama" class="sidebar-menu">
    @foreach ($groups as $label => $items)
        <section class="sidebar-menu-group" aria-labelledby="sidebar-group-{{ $loop->index }}">
            <h2 id="sidebar-group-{{ $loop->index }}" class="sidebar-menu-label">{{ $label }}</h2>
            <div class="sidebar-nav">
                @foreach ($items as [$title, $url, $icon, $active])
                    <a href="{{ $url }}" class="nav-link w-full {{ $active ? 'nav-link-active' : '' }}" @if ($active) aria-current="page" @endif>
                        <span class="nav-link-icon"><x-icon :name="$icon" class="h-5 w-5" /></span>{{ $title }}
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</nav>
