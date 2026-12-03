@extends('layouts.user')

@section('title', 'Utang dan piutang')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        <x-page-header eyebrow="Catatan kesepakatan" title="Utang dan piutang" description="Pantau pinjaman, piutang, dan pembayaran yang sudah dicatat.">
            <x-button type="button" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'loan-create')">Tambah catatan</x-button>
        </x-page-header>
        @include('user.partials.finance-subnav')
        <form method="GET" action="{{ route('user.loans.index') }}" class="surface-card p-4" data-auto-submit>
            <x-segmented name="status" :label="__('ui.entity_status.active').' / '.__('ui.entity_status.archived')" :options="$statusOptions" :value="$status" />
            <x-button type="submit" class="sr-only" data-submit-default>{{ __('ui.habit.list_submit') }}</x-button>
        </form>
        <x-bottom-sheet name="loan-create" title="Tambah utang/piutang" :show="request('create') === 'loan' || (old('form_context') === 'loan-create' && $errors->any())">
            @if (old('form_context') === 'loan-create')
                <x-error-summary :errors="$errors->messages()" title="Utang/piutang belum tersimpan. Periksa isian berikut:" />
            @endif
            <form method="POST" action="{{ route('user.loans.store') }}" class="space-y-4" data-dirty-guard>
                @csrf
                <input type="hidden" name="form_context" value="loan-create">
                @include('user.loans.form', ['lockedByRepayments' => false])
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                    <x-button type="submit" variant="primary" icon="tambah" loading-text="Menyimpan utang/piutang…">Simpan catatan</x-button>
                </div>
            </form>
        </x-bottom-sheet>
        <section class="grid gap-3 sm:grid-cols-2">
            <article class="surface-card p-4"><p class="text-sm text-muted">Total piutang</p><strong class="mt-1 block text-xl" data-private>{{ rupiah($lent) }}</strong></article>
            <article class="surface-card p-4"><p class="text-sm text-muted">Total utang</p><strong class="mt-1 block text-xl" data-private>{{ rupiah($borrowed) }}</strong></article>
        </section>
        <section class="space-y-4">
            @forelse ($loans as $loan)
                <article class="surface-card p-5">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-success-soft text-success" aria-hidden="true">
                                <x-icon name="utang" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold">{{ $loan->direction->label() }} · {{ $loan->counterparty }}</h2>
                                <p class="text-sm text-muted">Tercatat {{ $loan->loan_date->translatedFormat('j M Y') }}@if($loan->due_on) · jatuh tempo {{ $loan->due_on->translatedFormat('j M Y') }}@endif</p>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2 md:items-end">
                            <div class="text-right">
                                <strong class="block tabular-nums" data-private>{{ rupiah($loan->amount) }}</strong>
                                <p class="text-sm text-muted">Sisa <strong data-private>{{ rupiah($loan->remaining_amount) }}</strong> · {{ $loan->due_label }}</p>
                            </div>
                            <div class="flex flex-wrap items-end gap-2">
                            @php
                                $loanActions = [];
                                if ($status === 'active') {
                                    $loanActions[] = ['type' => 'link', 'label' => 'Ubah catatan', 'href' => route('user.loans.edit', $loan), 'icon' => 'ubah'];
                                    $loanActions[] = [
                                        'type' => 'confirm',
                                        'label' => 'Arsipkan',
                                        'action' => route('user.loans.archive', $loan),
                                        'method' => 'PATCH',
                                        'title' => 'Arsipkan catatan?',
                                        'message' => 'Catatan '.$loan->counterparty.' tidak lagi muncul di agenda. Riwayat dan pembayaran tetap tersimpan.',
                                        'icon' => 'nonaktifkan',
                                        'tone' => 'secondary',
                                    ];
                                } else {
                                    $loanActions[] = ['type' => 'form', 'label' => 'Pulihkan', 'action' => route('user.loans.restore', $loan), 'method' => 'PATCH', 'icon' => 'kembali'];
                                    if ($loan->repayments->isEmpty()) {
                                        $loanActions[] = [
                                            'type' => 'confirm',
                                            'label' => 'Hapus permanen',
                                            'action' => route('user.loans.destroy', $loan),
                                            'title' => 'Hapus catatan permanen?',
                                            'message' => 'Catatan '.$loan->counterparty.' beserta transaksi awal terkait akan dihapus permanen.',
                                            'icon' => 'hapus',
                                        ];
                                    } else {
                                        $loanActions[] = ['type' => 'message', 'label' => 'Catatan memiliki pembayaran dan tidak dapat dihapus.'];
                                    }
                                }
                            @endphp
                            <x-shared-action-button :title="'Aksi utang/piutang: '.$loan->counterparty" :actions="$loanActions" :aria-label="'Aksi untuk '.$loan->counterparty" />
                        @if ($status === 'active' && $loan->remaining_amount > 0)
                            <form method="POST" action="{{ route('user.loans.repay', $loan) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="min-w-40 flex-1">
                                    <x-money-input id="repay-amount-{{ $loan->id }}" name="amount" label="Nominal" />
                                </div>
                                <x-button type="button" variant="secondary" class="min-h-12"
                                    data-fill-money-target="repay-amount-{{ $loan->id }}"
                                    data-fill-money-value="{{ $loan->remaining_amount }}">Lunasi penuh</x-button>
                                <div><label class="field-label" for="repay-date-{{ $loan->id }}">Tanggal</label><input id="repay-date-{{ $loan->id }}" name="paid_on" type="date" value="{{ $today }}" required class="form-control"></div>
                                <select name="wallet_id" aria-label="Dompet" class="form-control"><option value="">Tanpa dompet</option>@foreach ($wallets as $wallet)<option value="{{ $wallet->id }}">{{ $wallet->name }}</option>@endforeach</select>
                                <x-button variant="primary">Catat pembayaran</x-button>
                            </form>
                        @elseif ($loan->remaining_amount === 0)
                            <span class="rounded-full bg-primary-50 px-3 py-1 text-sm font-medium text-primary-800">Lunas</span>
                        @endif
                            </div>
                        </div>
                    </div>
                    @if($loan->reminder_message)
                        <div class="mt-4" x-data="{ copyState: '' }">
                            <label class="field-label" for="reminder-{{ $loan->id }}">Pesan pengingat siap salin</label>
                            <textarea id="reminder-{{ $loan->id }}" readonly rows="2" class="form-control">{{ $loan->reminder_message }}</textarea>
                            <div class="mt-2 flex items-center gap-3">
                                <x-button type="button" size="sm" variant="secondary" icon="selesai"
                                    x-on:click="copyState = ''; if (!navigator.clipboard?.writeText) { copyState = 'failed'; } else { navigator.clipboard.writeText($root.querySelector('textarea').value).then(() => { copyState = 'copied'; setTimeout(() => copyState = '', 2500); }).catch(() => { copyState = 'failed'; }); }">Salin pesan</x-button>
                                <span class="text-sm text-muted" role="status" aria-live="polite" x-show="copyState === 'copied'" x-cloak>Pesan disalin.</span>
                                <span class="text-sm text-danger" role="status" aria-live="polite" x-show="copyState === 'failed'" x-cloak>Gagal menyalin pesan. Salin teks secara manual.</span>
                            </div>
                        </div>
                    @endif
                    @foreach ($loan->repayments as $repayment)
                        <div class="mt-2 flex items-center justify-between border-t border-line pt-2 text-sm"><span>Pembayaran {{ $repayment->paid_on->translatedFormat('j M Y') }} · <span data-private>{{ rupiah($repayment->amount) }}</span></span>
                            @if ($status === 'active')
                                <x-shared-confirm-button :action="route('user.loans.repayments.cancel', [$loan, $repayment])"
                                    title="Batalkan pembayaran?"
                                    :message="'Pembayaran '.rupiah($repayment->amount).' pada '.$repayment->paid_on->translatedFormat('j F Y').' akan dihapus dan sisa pinjaman dihitung ulang.'"
                                    label="Batalkan pembayaran" icon="kembali" />
                            @endif
                        </div>
                    @endforeach
                </article>
            @empty
                <x-empty-state mascot="mascot-fox"
                    class="surface-card"
                    title="Belum ada catatan utang-piutang."
                    description="Catat kesepakatan agar jumlah dan tanggal pembayaran mudah diikuti."
                    :action-url="route('user.loans.index', ['create' => 'loan'])"
                    action-label="Tambah catatan pertama"
                >
                    <x-slot:icon><x-icon name="utang" /></x-slot:icon>
                </x-empty-state>
            @endforelse
        </section>
    </div>
@endsection
