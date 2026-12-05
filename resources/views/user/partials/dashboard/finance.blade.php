<section class="dashboard-summary-section" aria-labelledby="money-summary-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="concept-heading mb-0"><x-icon name="wl" /><div><h2 id="money-summary-heading" class="text-lg font-semibold">Ringkasan uang bulan ini</h2><p class="mt-1 text-sm text-muted">Saldo dihitung dari dompet dan catatan uangmu.</p></div></div>
        <a href="{{ route('user.money.index') }}" class="dashboard-action-link">Buka ringkasan</a>
    </div>
    <div class="money-summary-grid dashboard-money-summary mt-4">
        <article class="concept-stat"><b data-private>{{ rupiah($totalBalance) }}</b><span>saldo semua dompet</span></article>
        <article class="concept-stat"><b data-private>{{ rupiah($monthlySummary['income']) }}</b><span>pemasukan</span></article>
        <article class="concept-stat"><b data-private>{{ rupiah($monthlySummary['expense']) }}</b><span>pengeluaran</span></article>
        <article class="concept-stat"><b data-private>{{ rupiah($monthlySummary['net']) }}</b><span>sisa</span></article>
    </div>
</section>
