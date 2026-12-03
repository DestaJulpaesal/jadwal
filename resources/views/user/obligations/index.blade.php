@extends('layouts.user')

@section('title', 'Tagihan dan cicilan')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        @php
            $paymentContext = (string) old('form_context', '');
            $paymentObligation = $obligations->first(fn ($item) => $paymentContext === 'obligation-pay-'.$item->id);
        @endphp
        <x-page-header eyebrow="Tagihan dan cicilan" title="Tagihan dan cicilan" description="Pembayaran hanya dicatat pada periode yang jatuh tempo.">
            <x-button type="button" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'obligation-create')">Tambah tagihan/cicilan</x-button>
        </x-page-header>
        @include('user.partials.finance-subnav')
        <form method="GET" action="{{ route('user.obligations.index') }}" class="surface-card p-4" data-auto-submit>
            <x-segmented name="status" :label="__('ui.entity_status.active').' / '.__('ui.entity_status.archived')" :options="$statusOptions" :value="$status" />
            <x-button type="submit" class="sr-only" data-submit-default>{{ __('ui.habit.list_submit') }}</x-button>
        </form>
        <x-bottom-sheet name="obligation-create" title="Tambah tagihan/cicilan" :show="request('create') === 'obligation' || (old('form_context') === 'obligation-create' && $errors->any())">
            @if (old('form_context') === 'obligation-create')
                <x-error-summary :errors="$errors->messages()" title="Tagihan/cicilan belum tersimpan. Periksa isian berikut:" />
            @endif
            <form method="POST" action="{{ route('user.obligations.store') }}" class="space-y-4" data-dirty-guard>
                @csrf
                <input type="hidden" name="form_context" value="obligation-create">
                @include('user.obligations.form', ['lockedByPayments' => false])
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                    <x-button type="submit" variant="primary" icon="tambah" loading-text="Menyimpan tagihan/cicilan…">Simpan tagihan/cicilan</x-button>
                </div>
            </form>
        </x-bottom-sheet>
        <x-bottom-sheet name="obligation-payment" title="Tandai dibayar" :show="$paymentObligation !== null">
            @if ($paymentObligation && $errors->any())
                <x-error-summary :errors="$errors->messages()" title="Pembayaran belum dicatat. Periksa isian berikut:" />
            @endif
            <form method="POST" action="{{ $paymentObligation ? route('user.obligations.pay', $paymentObligation) : '#' }}" class="space-y-4" data-dirty-guard data-obligation-payment-form>
                @csrf
                <input type="hidden" name="form_context" value="{{ $paymentObligation ? 'obligation-pay-'.$paymentObligation->id : '' }}" data-obligation-payment-context>
                <input type="hidden" name="due_on" value="{{ old('due_on', $paymentObligation?->next_due?->toDateString()) }}" data-obligation-payment-due>
                <div class="rounded-xl bg-canvas p-3">
                    <p class="text-sm text-muted">Periode yang dibayar</p>
                    <strong data-obligation-payment-period>{{ $paymentObligation?->next_due?->translatedFormat('j F Y') ?? 'Pilih tagihan yang akan dibayar.' }}</strong>
                </div>
                <div>
                    <label class="field-label" for="paid-on">Tanggal dibayar</label>
                    <input id="paid-on" name="paid_on" type="date" value="{{ old('paid_on', $today) }}" required class="form-control" data-obligation-payment-date>
                </div>
                <x-money-input id="paid-amount" name="amount_paid" label="Nominal" :value="$paymentObligation?->amount ?? ''" :error="$errors->first('amount_paid')" />
                <div>
                    <label class="field-label" for="paid-wallet">Dompet pembayaran <span class="optional-mark">(opsional)</span></label>
                    <select id="paid-wallet" name="wallet_id" class="form-control">
                        <option value="">Tanpa dompet</option>
                        @foreach ($wallets as $wallet)
                            <option value="{{ $wallet->id }}" @selected(old('wallet_id', $paymentObligation?->wallet_id) == $wallet->id)>{{ $wallet->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                    <x-button type="submit" variant="primary" icon="selesai" loading-text="Mencatat pembayaran…">Catat pembayaran</x-button>
                </div>
            </form>
        </x-bottom-sheet>
        <section class="space-y-4">
            @forelse ($obligations as $obligation)
                @php
                    $obligationActions = [];
                    if ($status === 'active') {
                        $obligationActions[] = ['type' => 'link', 'label' => 'Ubah tagihan/cicilan', 'href' => route('user.obligations.edit', $obligation), 'icon' => 'ubah'];
                        $obligationActions[] = [
                            'type' => 'confirm',
                            'label' => 'Arsipkan',
                            'action' => route('user.obligations.archive', $obligation),
                            'method' => 'PATCH',
                            'title' => 'Arsipkan tagihan/cicilan?',
                            'message' => 'Tagihan/cicilan '.$obligation->title.' tidak lagi muncul di agenda. Riwayat pembayarannya tetap tersimpan.',
                            'icon' => 'nonaktifkan',
                            'tone' => 'secondary',
                        ];
                    } else {
                        $obligationActions[] = ['type' => 'form', 'label' => 'Pulihkan', 'action' => route('user.obligations.restore', $obligation), 'method' => 'PATCH', 'icon' => 'kembali'];
                        if ($obligation->payments->isEmpty()) {
                            $obligationActions[] = [
                                'type' => 'confirm',
                                'label' => 'Hapus permanen',
                                'action' => route('user.obligations.destroy', $obligation),
                                'title' => 'Hapus tagihan/cicilan permanen?',
                                'message' => 'Tagihan/cicilan '.$obligation->title.' akan dihapus permanen.',
                                'icon' => 'hapus',
                            ];
                        } else {
                            $obligationActions[] = ['type' => 'message', 'label' => 'Tagihan/cicilan memiliki riwayat pembayaran dan tidak dapat dihapus.'];
                        }
                    }
                @endphp
                <article class="surface-card p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-warning-soft text-warning" aria-hidden="true">
                                <x-icon name="tagihan" class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold">{{ $obligation->title }}</h2>
                                <p class="text-sm text-muted">{{ $obligation->kind->label() }} · tanggal {{ $obligation->due_day }} setiap bulan</p>
                                @if($obligation->kind->value === 'installment')
                                    <p class="mt-1 text-sm text-muted">{{ $obligation->paid_installments }} dari {{ $obligation->installments_total }} · sisa {{ max(0, $obligation->installments_total - $obligation->paid_installments) }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col gap-2 sm:items-end">
                            <strong class="text-right tabular-nums" data-private>{{ rupiah($obligation->amount) }}</strong>
                            <div class="flex flex-wrap items-end gap-2">
                            <x-shared-action-button :title="'Aksi tagihan/cicilan: '.$obligation->title" :actions="$obligationActions" :aria-label="'Aksi untuk '.$obligation->title" />
                            @if ($status === 'active' && $obligation->next_due)
                                <x-button type="button" variant="primary" icon="selesai"
                                    data-obligation-payment-trigger
                                    data-action="{{ route('user.obligations.pay', $obligation) }}"
                                    data-id="{{ $obligation->id }}"
                                    data-due="{{ $obligation->next_due->toDateString() }}"
                                    data-period="{{ $obligation->next_due->translatedFormat('j F Y') }}"
                                    data-amount="{{ $obligation->amount }}"
                                    data-wallet="{{ $obligation->wallet_id }}"
                                    data-today="{{ $today }}">Tandai dibayar</x-button>
                            @else
                                <span class="text-sm text-muted">{{ $obligation->installments_complete ? 'Semua cicilan sudah dicatat.' : 'Belum ada periode yang jatuh tempo.' }}</span>
                            @endif
                            </div>
                        </div>
                    </div>
                    @if ($obligation->next_due)<p class="mt-2 text-sm text-muted">Bayar periode tertua terlebih dahulu: {{ $obligation->next_due->translatedFormat('j F Y') }}.</p>@endif
                    <ul class="mt-4 divide-y divide-line border-t border-line">
                        @foreach ($obligation->periods->take(3) as $period)
                            <li class="flex min-h-11 items-center justify-between gap-3 py-2 text-sm">
                                <span>{{ __('ui.agenda.due') }} {{ $period['date']->translatedFormat('j M Y') }}</span>
                                <span class="text-right {{ str_starts_with($period['status'], __('ui.agenda.overdue')) ? 'font-medium text-danger' : 'text-muted' }}">{{ $period['status'] }}</span>
                            </li>
                        @endforeach
                        @if ($obligation->periods->count() > 3)
                            <li class="py-2">
                                <details>
                                    <summary class="min-h-11 cursor-pointer py-3 text-sm font-medium text-primary-700">Lihat semua ({{ $obligation->periods->count() }} periode)</summary>
                                    <ul class="divide-y divide-line">
                                        @foreach ($obligation->periods->slice(3) as $period)
                                            <li class="flex min-h-11 items-center justify-between gap-3 py-2 text-sm">
                                                <span>{{ __('ui.agenda.due') }} {{ $period['date']->translatedFormat('j M Y') }}</span>
                                                <span class="text-right {{ str_starts_with($period['status'], __('ui.agenda.overdue')) ? 'font-medium text-danger' : 'text-muted' }}">{{ $period['status'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </li>
                        @endif
                    </ul>
                    @if ($obligation->payments->isNotEmpty())<p class="mt-2 text-xs text-muted">{{ $obligation->payments->count() }} pembayaran tercatat.</p>@endif
                    @foreach ($obligation->payments as $payment)
                        <div class="mt-2 flex items-center justify-between border-t border-line pt-2 text-sm"><span>{{ __('ui.agenda.due') }} {{ $payment->due_on->translatedFormat('j M Y') }} · dibayar {{ rupiah($payment->amount_paid) }}</span>
                            @if ($status === 'active')
                                <x-shared-confirm-button :action="route('user.obligations.payments.cancel', [$obligation, $payment])"
                                    title="Batalkan pembayaran?"
                                    :message="'Pembayaran '.rupiah($payment->amount_paid).' untuk periode '.$payment->due_on->translatedFormat('j F Y').' akan dihapus dan saldo dompet dihitung ulang.'"
                                    label="Batalkan pembayaran" icon="kembali" />
                            @endif
                        </div>
                    @endforeach
                </article>
            @empty
                <x-empty-state mascot="mascot-fox"
                    class="surface-card"
                    title="Belum ada tagihan atau cicilan."
                    description="Catat pembayaran rutin agar tanggal jatuh tempo mudah diingat."
                    :action-url="route('user.obligations.index', ['create' => 'obligation'])"
                    action-label="Tambah tagihan pertama"
                >
                    <x-slot:icon><x-icon name="tagihan" /></x-slot:icon>
                </x-empty-state>
            @endforelse
        </section>
    </div>
@endsection
