@php($month = request('month', now(auth()->user()->timezone)->format('Y-m')))

<x-subnav label="Keuangan" :items="[
    ['label' => 'Ringkasan', 'concept' => 'trophy', 'url' => route('user.money.index', ['section' => 'overview', 'month' => $month]), 'active' => request()->routeIs('user.money.index') && request('section', 'overview') === 'overview'],
    ['label' => 'Transaksi', 'concept' => 'rc', 'url' => route('user.money.index', ['section' => 'transactions', 'month' => $month]), 'active' => (request()->routeIs('user.money.*') && request('section') === 'transactions') || request()->routeIs('user.money.transactions.*')],
    ['label' => 'Dompet', 'concept' => 'wl', 'url' => route('user.money.index', ['section' => 'wallets', 'month' => $month]), 'active' => request()->routeIs('user.money.index') && request('section') === 'wallets'],
    ['label' => 'Berulang', 'concept' => 'leaf', 'url' => route('user.money.index', ['section' => 'recurring', 'month' => $month]), 'active' => request()->routeIs('user.money.index') && request('section') === 'recurring'],
    ['label' => 'Tagihan', 'concept' => 'bk', 'url' => route('user.obligations.index', ['month' => $month]), 'active' => request()->routeIs('user.obligations.*')],
    ['label' => 'Utang-piutang', 'concept' => 'dt', 'url' => route('user.loans.index', ['month' => $month]), 'active' => request()->routeIs('user.loans.*')],
    ['label' => 'Laporan', 'concept' => 'cloud', 'url' => route('user.reports.index', ['month' => $month]), 'active' => request()->routeIs('user.reports.*')],
]" />
