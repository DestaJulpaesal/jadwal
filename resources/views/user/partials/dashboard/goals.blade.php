<section class="dashboard-summary-section" aria-labelledby="goals-summary-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="concept-heading mb-0"><x-icon name="star" /><div><h2 id="goals-summary-heading" class="text-lg font-semibold">Target aktif</h2><p class="mt-1 text-sm text-muted">Langkah yang sedang kamu kejar.</p></div></div>
        <a href="{{ route('user.goals.index') }}" class="dashboard-action-link">Kelola target</a>
    </div>
    @forelse ($activeGoals as $goal)
        <div class="concept-item flex-wrap">
            <div class="min-w-0 flex-1">
                <p class="break-words font-medium">{{ $goal->title }}</p>
                <p class="text-sm text-muted">{{ $goal->current_value }} / {{ $goal->target_value }} {{ $goal->unit }}</p>
                <x-progress-bar class="mt-2 max-w-xl" :value="$goal->progress_percent" :label="'Progres '.$goal->title" />
            </div>
            <strong class="shrink-0">{{ $goal->progress_percent }}%</strong>
        </div>
    @empty
        <p class="dashboard-inline-empty">Belum ada target aktif. <a href="{{ route('user.goals.index') }}" class="font-semibold underline">Tambah target</a></p>
    @endforelse
</section>
