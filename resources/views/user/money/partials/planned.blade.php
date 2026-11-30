        <section class="surface-card p-5">
            <div class="concept-card-header">
                <div><h2 class="text-lg font-semibold">Rencana pengeluaran</h2><p class="text-sm">Tagihan dan cicilan yang belum dibayar pada bulan ini.</p></div>
                <strong class="text-lg" data-private>{{ rupiah($plannedTotal) }}</strong>
            </div>
            <ul class="concept-list">
                @forelse ($plannedObligations as $obligation)
                    <li class="concept-item">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $obligation->title }}</p>
                            <p class="text-sm">{{ $obligation->kind->label() }} · jatuh tempo {{ $obligation->planned_due_on->translatedFormat('j M Y') }}</p>
                        </div>
                        <strong class="shrink-0" data-private>{{ rupiah($obligation->amount) }}</strong>
                    </li>
                @empty
                    <li class="py-4 text-sm text-muted">Tidak ada tagihan atau cicilan yang belum dibayar pada bulan ini. <a class="font-semibold underline" href="{{ route('user.obligations.index', ['create' => 'obligation']) }}">Tambah pengingat</a></li>
                @endforelse
            </ul>
        </section>
        <section class="surface-card p-5">
            <div class="concept-card-header">
                <div><h2 class="text-lg font-semibold">Rencana utang dan piutang</h2><p class="text-sm">Sisa pembayaran atau penerimaan yang jatuh tempo bulan ini atau masih terlambat.</p></div>
                <div class="text-right text-sm">
                    <p class="text-success">Piutang masuk: <strong data-private>{{ rupiah($plannedLoanIncome) }}</strong></p>
                    <p class="text-danger">Utang keluar: <strong data-private>{{ rupiah($plannedLoanExpense) }}</strong></p>
                </div>
            </div>
            <ul class="concept-list">
                @forelse ($plannedLoans as $loan)
                    <li class="concept-item">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $loan->direction->label() }} · {{ $loan->counterparty }}</p>
                            <p class="text-sm">
                                @if ($loan->planned_status === 'overdue')
                                    <span class="font-semibold text-danger">Terlambat</span> ·
                                @endif
                                {{ __('ui.agenda.due') }} {{ $loan->due_on->translatedFormat('j M Y') }}
                            </p>
                        </div>
                        <strong class="shrink-0 {{ $loan->direction === \App\Enums\LoanDirection::Lent ? 'text-success' : 'text-danger' }}" data-private>
                            {{ $loan->direction === \App\Enums\LoanDirection::Lent ? '+' : '−' }}{{ rupiah($loan->planned_amount) }}
                        </strong>
                    </li>
                @empty
                    <li class="py-4 text-sm text-muted">Tidak ada utang atau piutang yang jatuh tempo atau terlambat. <a class="font-semibold underline" href="{{ route('user.loans.index', ['create' => 'loan']) }}">Tambah catatan</a></li>
                @endforelse
            </ul>
        </section>
