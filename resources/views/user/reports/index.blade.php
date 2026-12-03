@extends('layouts.user')

@section('title', 'Laporan bulanan')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        <x-page-header eyebrow="Tinjauan keuangan" title="Laporan bulanan" description="Bandingkan pemasukan dan pengeluaran berdasarkan bulan.">
            <x-month-switcher :month="$month" route="user.reports.index" :current-month="substr($today, 0, 7)" />
        </x-page-header>
        @include('user.partials.finance-subnav')
        <section class="grid gap-3 sm:grid-cols-3">
            <article class="surface-card p-4"><p class="text-sm text-muted">Pemasukan</p><strong class="mt-1 block text-xl" data-private>{{ rupiah($current['income']) }}</strong></article>
            <article class="surface-card p-4"><p class="text-sm text-muted">Pengeluaran</p><strong class="mt-1 block text-xl" data-private>{{ rupiah($current['expense']) }}</strong></article>
            <article class="surface-card p-4"><p class="text-sm text-muted">Sisa</p><strong class="mt-1 block text-xl" data-private>{{ rupiah($current['net']) }}</strong></article>
        </section>
        @php
            $trendMaximum = max(1, collect($trend)->flatMap(fn ($item) => [$item['income'], $item['expense']])->max() ?? 0);
        @endphp
        <section class="surface-card p-5" aria-labelledby="trend-title">
            <div class="concept-card-header">
                <div>
                    <h2 id="trend-title" class="text-lg font-semibold">Tren pemasukan dan pengeluaran</h2>
                    <p class="text-sm text-muted">Enam bulan hingga {{ $monthLabel }}.</p>
                </div>
                <div class="flex flex-wrap gap-3 text-sm" aria-label="Keterangan grafik">
                    <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-success" aria-hidden="true"></span>Pemasukan</span>
                    <span class="inline-flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-danger" aria-hidden="true"></span>Pengeluaran</span>
                </div>
            </div>
            <div class="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-6" aria-hidden="true">
                @foreach ($trend as $trendMonth)
                    <div class="flex min-w-0 flex-col items-center gap-2">
                        <div class="flex h-36 w-full items-end justify-center gap-1">
                            <span class="w-5 rounded-t bg-success" style="height: {{ $trendMonth['income'] > 0 ? max(4, (int) round($trendMonth['income'] * 100 / $trendMaximum)) : 0 }}%"></span>
                            <span class="w-5 rounded-t bg-danger" style="height: {{ $trendMonth['expense'] > 0 ? max(4, (int) round($trendMonth['expense'] * 100 / $trendMaximum)) : 0 }}%"></span>
                        </div>
                        <span class="text-xs font-medium">{{ $trendMonth['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="sr-only">
                <table>
                    <caption>Rincian grafik pemasukan dan pengeluaran enam bulan</caption>
                    <thead><tr><th scope="col">Bulan</th><th scope="col">Pemasukan</th><th scope="col">Pengeluaran</th></tr></thead>
                    <tbody>
                        @foreach ($trend as $trendMonth)
                            <tr><th scope="row">{{ $trendMonth['label'] }} {{ substr($trendMonth['month'], 0, 4) }}</th><td>{{ rupiah($trendMonth['income']) }}</td><td>{{ rupiah($trendMonth['expense']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="surface-card p-5">
            <h2 class="text-lg font-semibold">Dibanding bulan lalu</h2>
            <p class="mt-2 text-sm text-muted">Pengeluaran bulan {{ $previousMonthLabel }}: <strong data-private>{{ rupiah($previous['expense']) }}</strong></p>
            @if ($comparison === null)
                <p class="mt-1 text-sm text-muted">Belum ada data pengeluaran bulan lalu untuk dibandingkan.</p>
            @elseif ($comparison === 0)
                <p class="mt-1 text-sm">Pengeluaran sama seperti bulan lalu.</p>
            @else
                <p class="mt-1 text-sm">Pengeluaran {{ abs($comparison) }}% {{ $comparison > 0 ? 'lebih tinggi' : 'lebih rendah' }} dari bulan lalu.</p>
            @endif
        </section>
        <section class="surface-card p-5">
            <h2 class="text-lg font-semibold">Kategori pengeluaran terbesar</h2>
            @forelse ($categories as $category)
                <div class="mt-4">
                    <div class="mb-1 flex justify-between gap-3 text-sm"><span>{{ $category->category_name }}</span><strong data-private>{{ rupiah((int) $category->total) }}</strong></div>
                    <div class="h-2 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-label="Pengeluaran {{ $category->category_name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $largest ? (int) round($category->total * 100 / $largest) : 0 }}">
                        <div class="h-full rounded-full bg-primary-700" style="width: {{ $largest ? (int) round($category->total * 100 / $largest) : 0 }}%"></div>
                    </div>
                </div>
            @empty
                <p class="mt-3 text-sm text-muted">Belum ada pengeluaran berkategori pada bulan ini.</p>
                <x-button href="{{ route('user.money.index', ['section' => 'transactions', 'month' => $month, 'create' => 'transaction']) }}" variant="secondary" icon="tambah" class="mt-4">Catat pengeluaran pertama</x-button>
            @endforelse
        </section>
        <section class="surface-card p-5">
            <h2 class="text-lg font-semibold">Kategori pemasukan</h2>
            @forelse ($incomeCategories as $category)
                <div class="mt-4">
                    <div class="mb-1 flex justify-between gap-3 text-sm"><span>{{ $category->category_name }}</span><strong data-private>{{ rupiah((int) $category->total) }}</strong></div>
                    <div class="h-2 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-label="Pemasukan {{ $category->category_name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $largestIncome ? (int) round($category->total * 100 / $largestIncome) : 0 }}">
                        <div class="h-full rounded-full bg-success" style="width: {{ $largestIncome ? (int) round($category->total * 100 / $largestIncome) : 0 }}%"></div>
                    </div>
                </div>
            @empty
                <p class="mt-3 text-sm text-muted">Belum ada pemasukan berkategori pada bulan ini.</p>
            @endforelse
        </section>
        @include('user.money.budgets')
    </div>
@endsection
