@extends('layouts.user')

@section('title', 'Keuangan')

@section('content')
    <div class="mx-auto max-w-6xl space-y-5">
        <x-page-header eyebrow="Catatan pribadi" title="Keuangan" description="Pantau saldo dompet dan arus uang bulanan.">
            <div class="flex flex-wrap items-center gap-2">
                <p class="concept-chip">{{ $monthLabel }}</p>
                <x-button
                        :href="route('user.money.index', ['section' => 'transactions', 'create' => 'transaction', 'scan' => '1'])"
                    variant="secondary"
                    icon="tambah"
                >{{ __('ui.money.scan_receipt') }}</x-button>
            </div>
        </x-page-header>
        @include('user.partials.finance-subnav')
        @if ($negativeWallets->isNotEmpty())
            <x-alert type="warning">
                <p class="font-semibold">{{ __('ui.money.negative_wallets_title') }}</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($negativeWallets as $wallet)
                        <li>{{ $wallet->name }}: <strong data-private>{{ rupiah($wallet->calculated_balance) }}</strong></li>
                    @endforeach
                </ul>
                <p class="mt-2 text-sm">{{ __('ui.money.negative_wallets_help') }}</p>
            </x-alert>
        @endif
        @if ($section === 'overview')
        <section class="money-summary-grid" aria-label="Ringkasan keuangan">
            <article class="money-summary-card"><p class="text-sm">Pemasukan</p><p class="display-number mt-1" data-private>{{ rupiah($totals['income']) }}</p></article>
            <article class="money-summary-card"><p class="text-sm">Pengeluaran</p><p class="display-number mt-1" data-private>{{ rupiah($totals['expense']) }}</p></article>
            <article class="money-summary-card"><p class="text-sm">Sisa</p><p class="display-number mt-1" data-private>{{ rupiah($totals['net']) }}</p></article>
        </section>
        <p class="text-sm text-muted">{{ __('ui.money.monthly_net_help') }}</p>
        @endif
        @if ($section === 'overview')
        @include('user.money.budgets')
        @include('user.money.partials.planned')
        @endif
        @if ($section === 'recurring')
        <section class="surface-card p-5" aria-labelledby="recurring-heading">
            <div class="concept-card-header">
                <div class="concept-heading mb-0">
                    <x-icon name="leaf" />
                    <div>
                        <h2 id="recurring-heading" class="text-lg font-semibold">Transaksi berulang</h2>
                        <p class="text-sm">Buat pengeluaran dan pemasukan rutin agar tidak perlu mencatatnya berulang.</p>
                    </div>
                </div>
                @if ($status === 'active')
                    <x-button type="button" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'recurring-create')">Tambah</x-button>
                @endif
            </div>

            <form method="GET" action="{{ route('user.money.index') }}" class="mt-4 surface-card p-4" data-auto-submit>
                <input type="hidden" name="section" value="recurring">
                <x-segmented name="status" :label="'Status transaksi berulang'" :options="$statusOptions" :value="$status" />
                <x-button type="submit" class="sr-only" data-submit-default>Tampilkan</x-button>
            </form>

            <ul class="concept-list mt-4">
                @forelse ($recurringTransactions as $recurring)
                    @php
                        $frequencyLabel = match ($recurring->frequency) {
                            'daily' => 'Setiap '.$recurring->interval.' hari',
                            'weekly' => 'Setiap '.$recurring->interval.' minggu',
                            default => 'Setiap '.$recurring->interval.' bulan',
                        };
                    @endphp
                    <li class="concept-item flex-wrap">
                        <span class="min-w-0 flex-1">
                            <strong>{{ $recurring->title }}</strong>
                            <span class="mt-1 block text-sm text-muted">
                                {{ $recurring->type->label() }} · {{ $frequencyLabel }} · tanggal {{ $recurring->next_occurrence->translatedFormat('j M Y') }}
                            </span>
                        </span>
                        <strong class="tabular-nums" data-private>{{ rupiah($recurring->amount) }}</strong>
                        @if ($status === 'archived')
                            <form method="POST" action="{{ route('user.money.recurring.restore', $recurring) }}">
                                @csrf
                                <x-button size="sm" variant="secondary" icon="kembali">Aktifkan kembali</x-button>
                            </form>
                            <form method="POST" action="{{ route('user.money.recurring.destroy', $recurring) }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" size="sm" variant="danger" icon="hapus">Hapus</x-button>
                            </form>
                        @else
                            <x-button type="button" size="sm" variant="secondary" icon="ubah" x-data x-on:click="$dispatch('open-modal', 'recurring-edit-{{ $recurring->id }}')">Ubah</x-button>
                            <x-confirm-action :action="route('user.money.recurring.archive', $recurring)" method="PATCH"
                                title="Nonaktifkan transaksi berulang?"
                                message="Transaksi yang sudah dibuat tetap tersimpan. Pencatatan berikutnya akan dihentikan."
                                label="Nonaktifkan" tone="secondary" icon="nonaktifkan" />
                        @endif
                    </li>
                @empty
                    <li class="list-none">
                        <x-empty-state mascot="mascot-fox"
                            title="{{ $status === 'archived' ? 'Tidak ada transaksi berulang yang dinonaktifkan.' : 'Belum ada transaksi berulang.' }}"
                            description="Tambahkan gaji, langganan, belanja rutin, atau transfer berkala."
                        >
                            <x-slot:icon><x-icon name="leaf" /></x-slot:icon>
                        </x-empty-state>
                    </li>
                @endforelse
            </ul>
        </section>
        @endif
        @if ($section === 'recurring')
            <x-bottom-sheet name="recurring-create" title="Tambah transaksi berulang" :show="old('form_context') === 'recurring-create' && $errors->any()">
                @if (old('form_context') === 'recurring-create')
                    <x-error-summary :errors="$errors->messages()" title="Transaksi berulang belum tersimpan. Periksa isian berikut:" />
                @endif
                <form method="POST" action="{{ route('user.money.recurring.store') }}" class="space-y-4" data-dirty-guard>
                    @csrf
                    <input type="hidden" name="form_context" value="recurring-create">
                    <x-field id="recurring_title" label="Nama" required :error="$errors->first('title')">
                        <input id="recurring_title" name="title" value="{{ old('title') }}" maxlength="120" required class="form-control">
                    </x-field>
                    <x-segmented name="type" label="Jenis" :options="['expense' => 'Pengeluaran', 'income' => 'Pemasukan', 'transfer' => 'Pindah dana']" :value="old('type', 'expense')" required />
                    <x-money-input id="recurring_amount" name="amount" label="Nominal" :value="old('amount')" :error="$errors->first('amount')" />
                    <x-select id="recurring_wallet_id" name="wallet_id" label="Dompet" required :error="$errors->first('wallet_id')">
                        <option value="">Pilih dompet</option>
                        @foreach ($wallets as $wallet)
                            <option value="{{ $wallet->id }}" @selected(old('wallet_id') == $wallet->id)>{{ $wallet->name }}</option>
                        @endforeach
                    </x-select>
                    <div data-conditional-field data-condition-name="type" data-condition-value="transfer" data-condition-required hidden>
                        <x-select id="recurring_to_wallet_id" name="to_wallet_id" label="Dompet tujuan" required :error="$errors->first('to_wallet_id')">
                            <option value="">Pilih dompet tujuan</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}" @selected(old('to_wallet_id') == $wallet->id)>{{ $wallet->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div data-conditional-field data-condition-name="type" data-condition-except="transfer">
                        <x-select id="recurring_category_id" name="money_category_id" label="Kategori" optional>
                            <option value="">Tanpa kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('money_category_id') == $category->id)>{{ $category->type->label() }} · {{ $category->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-select id="recurring_frequency" name="frequency" label="Frekuensi" required>
                            <option value="daily" @selected(old('frequency') === 'daily')>Harian</option>
                            <option value="weekly" @selected(old('frequency') === 'weekly')>Mingguan</option>
                            <option value="monthly" @selected(old('frequency', 'monthly') === 'monthly')>Bulanan</option>
                        </x-select>
                        <x-field id="recurring_interval" label="Setiap" required :error="$errors->first('interval')">
                            <input id="recurring_interval" name="interval" type="number" min="1" max="12" value="{{ old('interval', 1) }}" required class="form-control">
                        </x-field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-datetime-quick id="recurring_starts_on" name="starts_on" label="Mulai" type="date" :value="old('starts_on', $today)" required />
                        <x-datetime-quick id="recurring_ends_on" name="ends_on" label="Berakhir" type="date" :value="old('ends_on')" optional />
                    </div>
                    <x-textarea id="recurring_note" name="note" label="Catatan" optional :value="old('note')" rows="2" maxlength="255" />
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                        <x-button type="submit" variant="primary" icon="selesai" loading-text="Menyimpan…">Simpan transaksi berulang</x-button>
                    </div>
                </form>
            </x-bottom-sheet>
            @foreach ($recurringTransactions as $recurring)
                @if ($status === 'active')
                    <x-bottom-sheet name="recurring-edit-{{ $recurring->id }}" title="Ubah transaksi berulang">
                        <form method="POST" action="{{ route('user.money.recurring.update', $recurring) }}" class="space-y-4" data-dirty-guard>
                            @csrf
                            @method('PATCH')
                            <x-field :id="'recurring_title_'.$recurring->id" label="Nama" required>
                                <input :id="'recurring_title_'.$recurring->id" name="title" value="{{ $recurring->title }}" maxlength="120" required class="form-control">
                            </x-field>
                            <x-segmented name="type" label="Jenis" :options="['expense' => 'Pengeluaran', 'income' => 'Pemasukan', 'transfer' => 'Pindah dana']" :value="$recurring->type->value" required />
                            <x-money-input :id="'recurring_amount_'.$recurring->id" name="amount" label="Nominal" :value="$recurring->amount" />
                            <x-select :id="'recurring_wallet_'.$recurring->id" name="wallet_id" label="Dompet" required>
                                @foreach ($wallets as $wallet)
                                    <option value="{{ $wallet->id }}" @selected($recurring->wallet_id == $wallet->id)>{{ $wallet->name }}</option>
                                @endforeach
                            </x-select>
                            <div data-conditional-field data-condition-name="type" data-condition-value="transfer" data-condition-required hidden>
                                <x-select :id="'recurring_to_wallet_'.$recurring->id" name="to_wallet_id" label="Dompet tujuan" required>
                                    @foreach ($wallets as $wallet)
                                        <option value="{{ $wallet->id }}" @selected($recurring->to_wallet_id == $wallet->id)>{{ $wallet->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <div data-conditional-field data-condition-name="type" data-condition-except="transfer">
                                <x-select :id="'recurring_category_'.$recurring->id" name="money_category_id" label="Kategori" optional>
                                    <option value="">Tanpa kategori</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected($recurring->money_category_id == $category->id)>{{ $category->type->label() }} · {{ $category->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <x-select :id="'recurring_frequency_'.$recurring->id" name="frequency" label="Frekuensi" required>
                                <option value="daily" @selected($recurring->frequency === 'daily')>Harian</option>
                                <option value="weekly" @selected($recurring->frequency === 'weekly')>Mingguan</option>
                                <option value="monthly" @selected($recurring->frequency === 'monthly')>Bulanan</option>
                            </x-select>
                            <x-field :id="'recurring_interval_'.$recurring->id" label="Interval" required>
                                <input :id="'recurring_interval_'.$recurring->id" name="interval" type="number" min="1" max="12" value="{{ $recurring->interval }}" required class="form-control">
                            </x-field>
                            <x-datetime-quick :id="'recurring_starts_'.$recurring->id" name="starts_on" label="Mulai" type="date" :value="$recurring->starts_on->toDateString()" required />
                            <x-datetime-quick :id="'recurring_ends_'.$recurring->id" name="ends_on" label="Berakhir" type="date" :value="$recurring->ends_on?->toDateString()" optional />
                            <x-textarea :id="'recurring_note_'.$recurring->id" name="note" label="Catatan" optional :value="$recurring->note" rows="2" maxlength="255" />
                            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                                <x-button type="submit" variant="primary" icon="ubah" loading-text="Memperbarui…">Simpan perubahan</x-button>
                            </div>
                        </form>
                    </x-bottom-sheet>
                @endif
            @endforeach
        @endif
        @if ($section === 'wallets')
        <section class="surface-card p-5">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-icon name="wl" /><div><h2 class="text-lg font-semibold">Dompet</h2><p class="text-sm">Saldo saat ini di setiap tempat penyimpanan uang.</p></div></div>
            </div>
            <form method="GET" action="{{ route('user.money.index') }}" class="mt-4 surface-card p-4" data-auto-submit>
                <input type="hidden" name="section" value="wallets">
                <x-segmented name="status" :label="__('ui.entity_status.active').' / '.__('ui.entity_status.archived')" :options="$statusOptions" :value="$status" />
                <x-button type="submit" class="sr-only" data-submit-default>{{ __('ui.habit.list_submit') }}</x-button>
            </form>
            <ul class="concept-list">
                @forelse ($wallets as $wallet)
                    <li class="grid gap-3 rounded-xl border border-line bg-surface p-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-info-soft text-info" aria-hidden="true">
                                <x-icon name="keuangan" class="h-5 w-5" />
                            </span>
                            <span class="min-w-0 flex-1 font-semibold">{{ $wallet->name }} <span class="block text-xs font-normal text-muted">{{ $wallet->type->label() }}</span></span>
                        </div>
                        <strong class="shrink-0 text-right tabular-nums" data-private>{{ rupiah($wallet->calculated_balance) }}</strong>
                        <div class="flex w-full flex-wrap gap-2 sm:col-span-2">
                            @if ($status === 'archived')
                                <form method="POST" action="{{ route('user.money.wallets.restore', $wallet) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button size="sm" variant="secondary" icon="kembali">Pulihkan</x-button>
                                </form>
                                @if ($wallet->transactions_count + $wallet->destination_transactions_count === 0)
                                    <form method="POST" action="{{ route('user.money.wallets.destroy', $wallet) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" size="sm" variant="danger" loading-text="Menghapus...">Hapus</x-button>
                                    </form>
                                @else
                                    <p class="w-full text-xs text-muted">Dompet memiliki transaksi dan tidak dapat dihapus. Riwayat dan saldo tetap tersimpan.</p>
                                @endif
                                @if ($wallet->calculated_balance !== 0)
                                    <p class="w-full text-xs font-medium text-warning-800">Saldo arsip {{ rupiah($wallet->calculated_balance) }} tidak masuk total saldo aktif.</p>
                                @endif
                            @else
                                <x-button type="button" size="sm" variant="secondary" icon="ubah" x-data x-on:click="$dispatch('open-modal', 'wallet-adjust-{{ $wallet->id }}')">{{ __('ui.wallet.adjustment.action') }}</x-button>
                                <x-button type="button" size="sm" variant="secondary" icon="ubah" x-data x-on:click="$dispatch('open-modal', 'wallet-edit-{{ $wallet->id }}')">Ubah nama</x-button>
                                <x-confirm-action :action="route('user.money.wallets.archive', $wallet)" method="PATCH"
                                    title="Arsipkan dompet?"
                                    :message="'Dompet '.$wallet->name.' tidak lagi tersedia untuk transaksi baru. Riwayat dan saldo tetap tersimpan.'"
                                    label="Arsipkan dompet" tone="secondary" icon="nonaktifkan" />
                            @endif
                        </div>
                        @if ($status !== 'archived')
                            <x-bottom-sheet name="wallet-adjust-{{ $wallet->id }}"
                                :title="__('ui.wallet.adjustment.title', ['wallet' => $wallet->name])"
                                :show="old('form_context') === 'wallet-adjust-'.$wallet->id && $errors->any()">
                                @if (old('form_context') === 'wallet-adjust-'.$wallet->id)
                                    <x-error-summary :errors="$errors->messages()" :title="__('ui.wallet.adjustment.error_summary')" />
                                @endif
                                <form method="POST" action="{{ route('user.money.wallets.adjustments.store', $wallet) }}" class="space-y-4" data-dirty-guard>
                                    @csrf
                                    <input type="hidden" name="form_context" value="wallet-adjust-{{ $wallet->id }}">
                                    <p class="text-sm text-muted">{{ __('ui.wallet.adjustment.current_balance') }} <strong data-private>{{ rupiah($wallet->calculated_balance) }}</strong></p>
                                    <x-field id="wallet-actual-balance-{{ $wallet->id }}"
                                        :label="__('ui.wallet.adjustment.actual_balance')"
                                        :help="__('ui.wallet.adjustment.help')"
                                        :error="$errors->first('actual_balance')"
                                        required>
                                        <input id="wallet-actual-balance-{{ $wallet->id }}"
                                            name="actual_balance"
                                            type="number"
                                            inputmode="numeric"
                                            step="1"
                                            min="-{{ \App\Support\Rupiah::MAX_AMOUNT }}"
                                            max="{{ \App\Support\Rupiah::MAX_AMOUNT }}"
                                            value="{{ old('actual_balance', $wallet->calculated_balance) }}"
                                            required
                                            class="form-control">
                                    </x-field>
                                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                        <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">{{ __('ui.wallet.adjustment.cancel') }}</x-button>
                                        <x-button type="submit" variant="primary" icon="ubah" loading-text="{{ __('ui.wallet.adjustment.saving') }}">{{ __('ui.wallet.adjustment.submit') }}</x-button>
                                    </div>
                                </form>
                            </x-bottom-sheet>
                        @endif
                        <x-bottom-sheet name="wallet-edit-{{ $wallet->id }}" title="Ubah nama dompet" :show="old('form_context') === 'wallet-edit-'.$wallet->id && $errors->any()">
                            @if (old('form_context') === 'wallet-edit-'.$wallet->id)
                                <x-error-summary :errors="$errors->messages()" title="Nama dompet belum diperbarui. Periksa isian berikut:" />
                            @endif
                            <form method="POST" action="{{ route('user.money.wallets.update', $wallet) }}" class="space-y-4" data-dirty-guard>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="form_context" value="wallet-edit-{{ $wallet->id }}">
                                <x-field id="wallet-name-{{ $wallet->id }}" label="Nama dompet" help="Ubah nama agar dompet mudah dikenali." required :error="$errors->first('name')">
                                    <input id="wallet-name-{{ $wallet->id }}" name="name" value="{{ old('name', $wallet->name) }}" maxlength="60" required autocapitalize="words" class="form-control">
                                </x-field>
                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                    <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                                    <x-button type="submit" variant="primary" icon="ubah" loading-text="Menyimpan nama dompet…">Simpan nama</x-button>
                                </div>
                            </form>
                        </x-bottom-sheet>
                    </li>
                @empty
                    <li class="list-none">
                        <x-empty-state mascot="mascot-fox" title="Belum ada dompet." description="Tambahkan dompet supaya saldo dan catatan uang bisa dikelompokkan.">
                            <x-slot:icon><x-icon name="keuangan" class="h-6 w-6" /></x-slot:icon>
                            <x-button type="button" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'wallet-create')">Tambah dompet pertama</x-button>
                        </x-empty-state>
                    </li>
                @endforelse
            </ul>
            @if ($wallets->isNotEmpty())
                <x-button type="button" class="mt-4" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'wallet-create')">Tambah dompet</x-button>
            @endif
        </section>
        <section class="surface-card p-5">
            <div class="concept-card-header">
                <div><h2 class="text-lg font-semibold">Kategori uang</h2><p class="text-sm">Kelompokkan pemasukan dan pengeluaran.</p></div>
                <x-button type="button" variant="secondary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'money-category-create')">Tambah kategori</x-button>
            </div>
            <ul class="concept-list">
                @forelse ($categories as $category)
                    <li class="concept-item flex-wrap">
                        <span class="min-w-0 flex-1">{{ $category->name }}</span>
                        <x-badge>{{ $category->type->label() }}</x-badge>
                        <x-button type="button" size="sm" variant="secondary" icon="ubah" x-data x-on:click="$dispatch('open-modal', 'money-category-edit-{{ $category->id }}')">Ubah kategori</x-button>
                        @if ($status === 'archived')
                            <form method="POST" action="{{ route('user.money.categories.restore', $category) }}">
                                @csrf
                                @method('PATCH')
                                <x-button size="sm" variant="secondary" icon="kembali">Pulihkan</x-button>
                            </form>
                            @if ($category->transactions_count + $category->obligations_count + $category->budgets_count === 0)
                                <form method="POST" action="{{ route('user.money.categories.destroy', $category) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" size="sm" variant="danger" loading-text="Menghapus...">Hapus</x-button>
                                </form>
                            @else
                                <p class="w-full text-xs text-muted">Kategori masih digunakan oleh transaksi, tagihan, atau anggaran dan tidak dapat dihapus. Arsipnya tidak mengubah riwayat.</p>
                            @endif
                        @else
                            <x-confirm-action :action="route('user.money.categories.archive', $category)" method="PATCH"
                                title="Arsipkan kategori?"
                                :message="'Kategori '.$category->name.' tidak lagi muncul untuk catatan baru. Riwayat transaksi tetap tersimpan.'"
                                label="Arsipkan" tone="secondary" icon="nonaktifkan" />
                        @endif
                        <x-bottom-sheet name="money-category-edit-{{ $category->id }}" title="Ubah kategori" :show="old('form_context') === 'money-category-edit-'.$category->id && $errors->any()">
                            @if (old('form_context') === 'money-category-edit-'.$category->id)
                                <x-error-summary :errors="$errors->messages()" title="Kategori belum diperbarui. Periksa isian berikut:" />
                            @endif
                            <form method="POST" action="{{ route('user.money.categories.update', $category) }}" class="space-y-4" data-dirty-guard>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="form_context" value="money-category-edit-{{ $category->id }}">
                                <x-field id="money-category-name-{{ $category->id }}" label="Nama kategori" help="Jenis kategori tetap {{ $category->type->label() }}." required :error="$errors->first('name')">
                                    <input id="money-category-name-{{ $category->id }}" name="name" value="{{ old('name', $category->name) }}" maxlength="60" required autocapitalize="words" class="form-control">
                                </x-field>
                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                    <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                                    <x-button type="submit" variant="primary" icon="ubah" loading-text="Menyimpan kategori…">Simpan kategori</x-button>
                                </div>
                            </form>
                        </x-bottom-sheet>
                    </li>
                @empty
                    <li class="list-none">
                        <x-empty-state mascot="mascot-fox" title="Belum ada kategori khusus." description="Kategori membantu membaca pola pemasukan dan pengeluaranmu.">
                            <x-slot:icon><x-icon name="filter" class="h-6 w-6" /></x-slot:icon>
                            <x-button type="button" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'money-category-create')">Tambah kategori pertama</x-button>
                        </x-empty-state>
                    </li>
                @endforelse
            </ul>
        </section>
        @endif
        @if ($section === 'transactions')
        <div class="money-panel-grid grid gap-5">
            <section class="surface-card p-5">
                <div class="concept-card-header">
                    <div><h2 class="text-lg font-semibold">Transaksi</h2><p class="text-sm">Catatan uang untuk bulan yang dipilih.</p></div>
                    <x-month-switcher :month="$month" route="user.money.index" :current-month="substr($today, 0, 7)"
                        :query="array_merge(['section' => 'transactions'], $filters)" />
                </div>
                <x-button type="button" class="mt-4" variant="primary" icon="tambah" x-data x-on:click="$dispatch('open-modal', 'transaction-create')">Catat transaksi</x-button>
                <details class="mt-4 rounded-xl border border-line" @if ($transactionFilterCount > 0) open @endif>
                    <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-3 font-semibold">
                        <span class="inline-flex items-center gap-2"><x-icon name="filter" class="h-5 w-5" />Filter transaksi</span>
                        <span class="text-sm font-normal text-muted" aria-live="polite">
                            {{ $transactionFilterCount > 0 ? $transactionFilterCount.' filter aktif' : 'Belum ada filter aktif' }}
                        </span>
                    </summary>
                    <form method="GET" action="{{ route('user.money.index') }}" class="grid gap-4 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-4" data-auto-submit>
                        <input type="hidden" name="section" value="transactions">
                        <input type="hidden" name="month" value="{{ $month }}">
                        <div>
                            <label for="transaction-search" class="field-label">Cari catatan</label>
                            <input id="transaction-search" name="search" type="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Kata di catatan">
                        </div>
                        <div>
                            <label for="transaction-wallet-filter" class="field-label">Dompet</label>
                            <select id="transaction-wallet-filter" name="wallet_id" class="form-control">
                                <option value="">Semua dompet</option>
                                @foreach ($wallets as $wallet)
                                    <option value="{{ $wallet->id }}" @selected((string) ($filters['wallet_id'] ?? '') === (string) $wallet->id)>{{ $wallet->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="transaction-category-filter" class="field-label">Kategori</label>
                            <select id="transaction-category-filter" name="category_id" class="form-control">
                                <option value="">Semua kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->type->label() }} · {{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="transaction-type-filter" class="field-label">Jenis transaksi</label>
                            <select id="transaction-type-filter" name="type" class="form-control">
                                <option value="">Semua jenis</option>
                                @foreach (\App\Enums\TransactionType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                            <x-button type="submit" variant="primary" class="min-h-11">Terapkan filter</x-button>
                            <x-button :href="route('user.money.index', ['section' => 'transactions', 'month' => $month])" variant="secondary" class="min-h-11">Reset</x-button>
                        </div>
                    </form>
                </details>
                <ul class="grid gap-4">
                    @if ($transactions->isEmpty())
                        <li class="list-none">
                            <x-empty-state mascot="mascot-fox"
                                title="Belum ada transaksi pada bulan ini."
                                description="Catat pemasukan, pengeluaran, atau transfer untuk mulai melihat arus uang."
                                :action-url="route('user.money.index', ['section' => 'transactions', 'create' => 'transaction'])"
                                action-label="Catat transaksi pertama"
                            >
                                <x-slot:icon><x-icon name="keuangan" /></x-slot:icon>
                            </x-empty-state>
                        </li>
                    @else
                        @foreach ($transactions->getCollection()->groupBy(fn ($transaction) => $transaction->occurred_on->toDateString()) as $dayTransactions)
                            @php
                                $day = $dayTransactions->first()->occurred_on;
                                $dayTotals = $dailyTotals->get($day->toDateString());
                            @endphp
                            <li class="list-none">
                                <h3 class="mb-2 font-semibold">{{ $day->translatedFormat('l, j F Y') }}</h3>
                                @if ($dayTotals)
                                    <p class="mb-3 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted">
                                        <span>Masuk <strong class="text-ink" data-private>{{ rupiah((int) $dayTotals->income) }}</strong></span>
                                        <span>Keluar <strong class="text-ink" data-private>{{ rupiah((int) $dayTotals->expense) }}</strong></span>
                                        <span>Transfer <strong class="text-ink" data-private>{{ rupiah((int) $dayTotals->transfers) }}</strong></span>
                                    </p>
                                @endif
                                <ul class="grid gap-2">
                                    @foreach ($dayTransactions as $transaction)
                                        @php
                                            $transactionTitle = $transaction->source_type === 'adjustment'
                                                ? __('ui.money.adjustment_label')
                                                : ($transaction->moneyCategory?->name ?? $transaction->type->label());
                                            $icon = match ($transaction->type) {
                                                \App\Enums\TransactionType::Expense => 'ui-minus',
                                                \App\Enums\TransactionType::Transfer => 'ui-transfer',
                                                default => 'ui-plus',
                                            };
                                            $iconColor = match ($transaction->type) {
                                                \App\Enums\TransactionType::Expense => 'bg-danger-soft text-danger',
                                                \App\Enums\TransactionType::Transfer => 'bg-info-soft text-info',
                                                default => 'bg-success-soft text-success',
                                            };
                                        @endphp
                                        <li class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-xl border border-line bg-white p-3 sm:p-4">
                                            <span class="flex h-11 w-11 items-center justify-center rounded-full {{ $iconColor }}" aria-hidden="true">
                                                <x-icon :name="$icon" class="h-5 w-5" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="break-words font-semibold">{{ $transactionTitle }}</p>
                                                <p class="mt-1 text-sm text-muted">
                                                    {{ $transaction->wallet->name }}@if($transaction->destinationWallet) → {{ $transaction->destinationWallet->name }}@endif
                                                </p>
                                                @if ($transaction->note && $transaction->source_type !== 'adjustment')
                                                    <p class="mt-1 break-words text-sm text-muted">{{ $transaction->note }}</p>
                                                @endif
                                            </div>
                                            <div class="flex flex-col items-end gap-2">
                                                <strong class="money-transaction-amount tabular-nums" data-private>
                                                    <span class="sr-only">{{ $transaction->type->label() }}: </span>
                                                    @if ($transaction->type === \App\Enums\TransactionType::Transfer)
                                                        <x-icon name="ui-transfer" class="h-4 w-4" />
                                                    @else
                                                        {{ $transaction->type === \App\Enums\TransactionType::Expense ? '−' : '+' }}
                                                    @endif
                                                    {{ rupiah($transaction->amount) }}
                                                </strong>
                                                @php
                                                    $transactionActions = [];
                                                    if ($transaction->source_type === null && ! $transaction->wallet?->archived_at && ! $transaction->destinationWallet?->archived_at && ! $transaction->moneyCategory?->archived_at) {
                                                        $transactionActions[] = ['type' => 'link', 'label' => 'Ubah transaksi', 'href' => route('user.money.transactions.edit', $transaction), 'icon' => 'ubah'];
                                                    }
                                                    if ($transaction->source_type === null || $transaction->source_type === 'adjustment') {
                                                        $transactionActions[] = [
                                                            'type' => 'form',
                                                            'label' => 'Hapus',
                                                            'action' => route('user.money.transactions.destroy', $transaction),
                                                            'method' => 'DELETE',
                                                            'icon' => 'hapus',
                                                        ];
                                                    } elseif ($transaction->source_type === 'obligation_payment') {
                                                        $transactionActions[] = ['type' => 'link', 'label' => 'Batalkan pembayaran', 'href' => route('user.obligations.index'), 'icon' => 'kembali'];
                                                    } elseif ($transaction->source_type === 'loan_repayment') {
                                                        $transactionActions[] = ['type' => 'link', 'label' => 'Batalkan pembayaran', 'href' => route('user.loans.index'), 'icon' => 'kembali'];
                                                    } elseif ($transaction->source_type === 'loan') {
                                                        $transactionActions[] = ['type' => 'link', 'label' => 'Kelola utang/piutang', 'href' => route('user.loans.index'), 'icon' => 'ubah'];
                                                    }
                                                @endphp
                                                @if ($transactionActions)
                                                    <x-shared-action-button :title="'Aksi transaksi: '.$transactionTitle" :actions="$transactionActions" :aria-label="'Aksi untuk '.$transactionTitle" />
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    @endif
                </ul>
                <div class="mt-4">{{ $transactions->links() }}</div>
            </section>
        </div>
        @endif
        @if ($section === 'wallets')
            @php
                $walletProviderLogos = [
                    'BCA' => ['file' => 'bca.svg', 'background' => 'bg-primary-700'],
                    'BNI' => ['file' => 'bni.png', 'background' => 'bg-white'],
                    'BRI' => ['file' => 'bri.png', 'background' => 'bg-white'],
                    'CIMB Niaga' => ['file' => 'cimb-niaga.svg', 'background' => 'bg-primary-700'],
                    'Jenius' => ['file' => 'jenius.svg', 'background' => 'bg-white'],
                    'Mandiri' => ['file' => 'mandiri.png', 'background' => 'bg-white'],
                    'BSI' => ['file' => 'bsi.png', 'background' => 'bg-white'],
                    'BTN' => ['file' => 'btn.png', 'background' => 'bg-white'],
                    'Permata' => ['file' => 'permata.png', 'background' => 'bg-white'],
                    'Jago' => ['file' => 'jago.png', 'background' => 'bg-white'],
                    'SeaBank' => ['file' => 'seabank-app.png', 'background' => 'bg-white'],
                    'DANA' => ['file' => 'dana.png', 'background' => 'bg-white'],
                    'GoPay' => ['file' => 'gopay.webp', 'background' => 'bg-white'],
                    'i.saku' => ['file' => 'i-saku.png', 'background' => 'bg-white'],
                    'LinkAja' => ['file' => 'linkaja.svg', 'background' => 'bg-primary-700'],
                    'OVO' => ['file' => 'ovo.png', 'background' => 'bg-primary-700'],
                    'ShopeePay' => ['file' => 'shopeepay.svg', 'background' => 'bg-primary-700'],
                ];
            @endphp
            <x-bottom-sheet name="wallet-create" title="Tambah dompet" :show="old('form_context') === 'wallet-create' && $errors->any()">
                @if (old('form_context') === 'wallet-create')
                    <x-error-summary :errors="$errors->messages()" title="Dompet belum tersimpan. Periksa isian berikut:" />
                @endif
                <form method="POST" action="{{ route('user.money.wallets.store') }}" class="space-y-4" data-dirty-guard>
                    @csrf
                    <input type="hidden" name="form_context" value="wallet-create">
                    <x-field id="wallet_name" label="Nama dompet" :help="__('ui.wallet.name_help')" required :error="$errors->first('name')">
                        <input id="wallet_name" name="name" value="{{ old('name', 'Dompet tunai') }}" required maxlength="60" autocapitalize="words" data-validate-on-blur class="form-control">
                    </x-field>
                    <x-segmented name="type" label="Jenis dompet"
                        :options="collect($walletTypes)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()"
                        :value="old('type', $walletTypes[0]->value)" help="Pilih tempat penyimpanan uang ini." required
                        :error="$errors->first('type')" />
                    <div data-conditional-field data-condition-name="type" data-condition-value="bank" class="space-y-2">
                        <p class="field-label">{{ __('ui.wallet.bank_heading') }}</p>
                        <p class="field-help">{{ __('ui.wallet.provider_help') }}</p>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach (__('ui.wallet.providers.bank') as $provider)
                                @php($logo = $walletProviderLogos[$provider] ?? null)
                                <button type="button" class="flex min-h-20 flex-col items-center justify-center gap-1 rounded-xl border border-line bg-white px-2 py-2 text-sm font-semibold text-ink transition-colors hover:bg-primary-50 aria-pressed:border-primary-700 aria-pressed:bg-primary-50" data-wallet-preset="{{ $provider }}" data-wallet-type="bank" aria-pressed="{{ old('name') === $provider ? 'true' : 'false' }}">
                                    <span class="flex h-9 w-16 items-center justify-center rounded-md {{ $logo['background'] ?? 'bg-primary-50 text-primary-700' }}">
                                        @if ($logo)
                                            <img src="{{ asset('images/wallets/'.$logo['file']) }}" alt="" class="max-h-8 max-w-14 object-contain" loading="lazy" decoding="async">
                                        @else
                                            <x-icon name="keuangan" class="h-5 w-5" />
                                        @endif
                                    </span>
                                    <span>{{ $provider }}</span>
                                </button>
                            @endforeach
                            <button type="button" class="min-h-14 rounded-xl border border-line bg-white px-3 py-2 text-sm font-semibold text-ink transition-colors hover:bg-primary-50" data-wallet-custom data-wallet-type="bank">{{ __('ui.wallet.custom_provider') }}</button>
                        </div>
                    </div>
                    <div data-conditional-field data-condition-name="type" data-condition-value="ewallet" class="space-y-2">
                        <p class="field-label">{{ __('ui.wallet.ewallet_heading') }}</p>
                        <p class="field-help">{{ __('ui.wallet.provider_help') }}</p>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach (__('ui.wallet.providers.ewallet') as $provider)
                                @php($logo = $walletProviderLogos[$provider] ?? null)
                                <button type="button" class="flex min-h-20 flex-col items-center justify-center gap-1 rounded-xl border border-line bg-white px-2 py-2 text-sm font-semibold text-ink transition-colors hover:bg-primary-50 aria-pressed:border-primary-700 aria-pressed:bg-primary-50" data-wallet-preset="{{ $provider }}" data-wallet-type="ewallet" aria-pressed="{{ old('name') === $provider ? 'true' : 'false' }}">
                                    <span class="flex h-9 w-16 items-center justify-center rounded-md {{ $logo['background'] ?? 'bg-primary-50 text-primary-700' }}">
                                        @if ($logo)
                                            <img src="{{ asset('images/wallets/'.$logo['file']) }}" alt="" class="max-h-8 max-w-14 object-contain" loading="lazy" decoding="async">
                                        @else
                                            <x-icon name="keuangan" class="h-5 w-5" />
                                        @endif
                                    </span>
                                    <span>{{ $provider }}</span>
                                </button>
                            @endforeach
                            <button type="button" class="min-h-14 rounded-xl border border-line bg-white px-3 py-2 text-sm font-semibold text-ink transition-colors hover:bg-primary-50" data-wallet-custom data-wallet-type="ewallet">{{ __('ui.wallet.custom_provider') }}</button>
                        </div>
                    </div>
                    <x-money-input id="opening_balance" name="opening_balance" label="Saldo awal" :value="old('opening_balance', '0')" :error="$errors->first('opening_balance')" />
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                        <x-button type="submit" variant="primary" icon="tambah" loading-text="Menyimpan dompet…">Simpan dompet</x-button>
                    </div>
                </form>
            </x-bottom-sheet>
            <x-bottom-sheet name="money-category-create" title="Tambah kategori" :show="old('form_context') === 'money-category-create' && $errors->any()">
                @if (old('form_context') === 'money-category-create')
                    <x-error-summary :errors="$errors->messages()" title="Kategori belum tersimpan. Periksa isian berikut:" />
                @endif
                <form method="POST" action="{{ route('user.money.categories.store') }}" class="space-y-4" data-dirty-guard>
                    @csrf
                    <input type="hidden" name="form_context" value="money-category-create">
                    <x-field id="category_name" label="Nama kategori" help="Pilih nama singkat yang mudah dikenali." required :error="$errors->first('name')">
                        <input id="category_name" name="name" value="{{ old('name') }}" maxlength="60" required autocapitalize="words" data-validate-on-blur class="form-control">
                    </x-field>
                    <x-segmented name="type" label="Jenis kategori" :options="['expense' => 'Pengeluaran', 'income' => 'Pemasukan']" :value="old('type', 'expense')" help="Pilih apakah kategori digunakan untuk uang keluar atau masuk." />
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                        <x-button type="submit" variant="primary" icon="tambah" loading-text="Menyimpan kategori…">Simpan kategori</x-button>
                    </div>
                </form>
            </x-bottom-sheet>
        @elseif ($section === 'transactions')
            <x-bottom-sheet name="transaction-create" title="Catat transaksi" :show="request('create') === 'transaction' || (old('form_context') === 'transaction-create' && $errors->any())">
                @if (old('form_context') === 'transaction-create')
                    <x-error-summary :errors="$errors->messages()" title="Transaksi belum tersimpan. Periksa isian berikut:" />
                @endif
                <form method="POST" action="{{ route('user.money.transactions.store') }}" class="space-y-4" data-dirty-guard data-offline-queue>
                    @csrf
                    <input type="hidden" name="form_context" value="transaction-create">
                    <x-segmented name="type" label="Jenis transaksi" :options="['expense' => 'Pengeluaran', 'income' => 'Pemasukan', 'transfer' => 'Pindah dana']" :value="old('type', $quickAdd['direction'] ?? 'expense')" required help="Pilih arah uang sebelum mengisi dompet dan kategori." />
                    <x-money-input id="transaction_amount" name="amount" label="Nominal" :value="$quickAdd['amount'] ?? ''" :error="$errors->first('amount')" />
                    <x-select id="transaction_wallet_id" name="wallet_id" label="Dompet" help="Pilih dompet yang dipakai. Untuk pindah dana, ini dompet asalnya." required :error="$errors->first('wallet_id')">
                        <option value="">Pilih dompet</option>
                        @foreach ($wallets as $wallet)
                            <option value="{{ $wallet->id }}" @selected(old('wallet_id') == $wallet->id)>{{ $wallet->name }}</option>
                        @endforeach
                    </x-select>
                    <div data-conditional-field data-condition-name="type" data-condition-value="transfer" data-condition-required hidden>
                        <x-select id="transaction_to_wallet_id" name="to_wallet_id" label="Dompet tujuan" help="Pilih dompet penerima untuk memindahkan dana." required :error="$errors->first('to_wallet_id')">
                            <option value="">Pilih dompet tujuan</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}" @selected(old('to_wallet_id') == $wallet->id)>{{ $wallet->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-datetime-quick id="transaction_date" name="occurred_on" label="Tanggal transaksi" type="date" :value="old('occurred_on', $quickAdd['date'] ?? $today)" :error="$errors->first('occurred_on')" required help="Tanggal ini dipakai untuk laporan bulanan." />
                    <div data-conditional-field data-condition-name="type" data-condition-except="transfer">
                        <x-select id="transaction_category_id" name="money_category_id" label="Kategori" help="Kategori membantu merangkum pemasukan dan pengeluaran." optional data-match-field="type">
                            <option value="">{{ __('ui.money.uncategorized') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" data-match-value="{{ $category->type->value }}" @selected(old('money_category_id') == $category->id)>{{ $category->type->label() }} · {{ $category->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-textarea id="transaction_note" name="note" label="Catatan" help="Tambahkan keterangan transaksi (opsional)." optional :error="$errors->first('note')" :value="old('note', $quickAdd['title'] ?? '')" rows="2" maxlength="255" autocomplete="off" />
                    <details class="rounded-lg border border-line p-3" @if (request('scan') === '1') open @endif>
                        <summary class="min-h-11 cursor-pointer py-2 font-semibold">Scan struk (opsional)</summary>
                        <div data-receipt-scan class="space-y-2 pt-2">
                        <input type="file" accept="image/*" capture="environment" data-receipt-input="camera" hidden>
                        <input type="file" accept="image/*" data-receipt-input="gallery" hidden>
                        <div class="flex flex-wrap gap-2">
                            <x-button type="button" variant="secondary" icon="tambah" data-receipt-trigger="camera">Foto struk</x-button>
                            <x-button type="button" variant="secondary" data-receipt-trigger="gallery">Pilih dari galeri</x-button>
                        </div>
                        <p class="field-help">Struk dibaca langsung di perangkat. Foto tidak dikirim ke mana pun. Dekatkan kamera sampai struk memenuhi layar dan pastikan terang.</p>
                        <p data-receipt-status class="text-sm" role="status" aria-live="polite"></p>
                        <div data-receipt-suggestions class="flex flex-wrap gap-2"></div>
                        </div>
                    </details>
                    <div class="sticky bottom-[-1.25rem] z-10 -mx-5 flex flex-col-reverse gap-2 border-t border-line bg-canvas px-5 pt-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:static sm:mx-0 sm:flex-row sm:justify-end sm:border-0 sm:bg-transparent sm:p-0">
                        <x-button type="button" variant="secondary" icon="kembali" x-on:click="$dispatch('close')">Batal</x-button>
                        <x-button type="submit" variant="primary" icon="selesai" loading-text="Menyimpan transaksi…">Simpan transaksi</x-button>
                    </div>
                </form>
            </x-bottom-sheet>
        @endif
    </div>
@endsection
