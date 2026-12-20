@extends('layouts.user')

@section('title', 'Periksa hasil tambah cepat')

@section('content')
    @php
        $kindLabels = ['task' => 'Tugas', 'habit' => 'Kebiasaan', 'calendar' => 'Kalender', 'transaction' => 'Transaksi', 'obligation' => 'Tagihan'];
        $weekdayLabels = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'];
        $frequencyLabels = ['daily' => 'Setiap hari', 'weekdays' => 'Hari kerja', 'weekly' => $parsed['weekday'] ? 'Setiap '.$weekdayLabels[$parsed['weekday']] : 'Setiap minggu'];
    @endphp
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.quick-add.index') }}" variant="ghost" icon="kembali" class="mb-3">Ubah kalimat</x-button>
        <div class="surface-card mt-3 p-5 sm:p-8">
            <x-form-hero eyebrow="Periksa sebelum disimpan" title="Hasil tambah cepat" description="Kami menebak jenis dan detail catatan. Kamu masih bisa mengubah semuanya di formulir berikutnya." icon="spark" tone="violet" />
            <div class="mt-6 rounded-xl border border-line bg-canvas p-4 sm:p-5">
                <p class="text-sm text-muted">Kalimatmu</p>
                <p class="mt-1 font-semibold text-ink">{{ $sentence }}</p>
                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-muted">Jenis</dt>
                        <dd class="mt-1 font-semibold">{{ $kindLabels[$parsed['kind']] }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">Judul</dt>
                        <dd class="mt-1 font-semibold">{{ $parsed['title'] }}</dd>
                    </div>
                    @if ($parsed['date'])
                        <div>
                            <dt class="text-sm text-muted">Tanggal</dt>
                            <dd class="mt-1 font-semibold">{{ $parsed['date'] }}</dd>
                        </div>
                    @endif
                    @if ($parsed['time'])
                        <div>
                            <dt class="text-sm text-muted">Waktu</dt>
                            <dd class="mt-1 font-semibold">{{ $parsed['time'] }}</dd>
                        </div>
                    @endif
                    @if ($parsed['amount'])
                        <div>
                            <dt class="text-sm text-muted">Nominal</dt>
                            <dd class="mt-1 font-semibold">Rp{{ number_format($parsed['amount'], 0, ',', '.') }}</dd>
                        </div>
                    @endif
                    @if ($parsed['direction'])
                        <div>
                            <dt class="text-sm text-muted">Arah transaksi</dt>
                            <dd class="mt-1 font-semibold">{{ $parsed['direction'] === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</dd>
                        </div>
                    @endif
                    @if ($parsed['frequency'])
                        <div>
                            <dt class="text-sm text-muted">Pengulangan</dt>
                            <dd class="mt-1 font-semibold">{{ $frequencyLabels[$parsed['frequency']] }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button href="{{ route('user.quick-add.index') }}" variant="secondary" icon="kembali">Buat ulang</x-button>
                <form method="POST" action="{{ route('user.quick-add.continue') }}">
                    @csrf
                    <x-select id="quick_add_kind" name="kind" label="Simpan sebagai" required>
                        @foreach ($kindLabels as $kind => $label)
                            <option value="{{ $kind }}" @selected($parsed['kind'] === $kind)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                    <x-button type="submit" variant="primary" icon="selesai">Lanjut ke formulir</x-button>
                </form>
            </div>
        </div>
    </div>
@endsection
