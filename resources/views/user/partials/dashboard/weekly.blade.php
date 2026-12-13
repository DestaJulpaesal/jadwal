<section class="surface-card space-y-4 p-5" aria-labelledby="weekly-summary-heading">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Ringkasan mingguan</p>
            <h2 id="weekly-summary-heading" class="mt-1 text-lg font-semibold">
                {{ $weeklySummary['start']->translatedFormat('j M') }}–{{ $weeklySummary['end']->translatedFormat('j M Y') }}
            </h2>
        </div>
        <x-icon name="star" class="h-8 w-8 text-primary" />
    </div>

    <p class="text-sm text-muted">{{ $weeklySummary['insight'] }}</p>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl bg-canvas p-3">
            <strong class="block text-xl">{{ $weeklySummary['completed_tasks'] }}</strong>
            <span class="text-sm text-muted">Tugas selesai</span>
        </div>
        <div class="rounded-xl bg-canvas p-3">
            <strong class="block text-xl">{{ $weeklySummary['habit_done'] }}</strong>
            <span class="text-sm text-muted">Kebiasaan tercatat</span>
        </div>
        @if (in_array('finance', $dashboardSections, true))
            <div class="rounded-xl bg-canvas p-3">
                <strong class="block text-xl">
                    @if (auth()->user()->hide_financial_amounts)
                        ••••••
                    @else
                        {{ \App\Support\Rupiah::format($weeklySummary['expense']) }}
                    @endif
                </strong>
                <span class="text-sm text-muted">Pengeluaran</span>
            </div>
        @endif
        @if (in_array('goals', $dashboardSections, true))
            <div class="rounded-xl bg-canvas p-3">
                <strong class="block text-xl">{{ count($weeklySummary['goals']) }}</strong>
                <span class="text-sm text-muted">Target aktif</span>
            </div>
        @endif
    </div>
</section>
