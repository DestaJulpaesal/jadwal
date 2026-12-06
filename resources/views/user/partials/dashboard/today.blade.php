@php
    $showHabits = in_array('habits', $dashboardSections, true);
    $showTodayTasks = in_array('today_tasks', $dashboardSections, true);
    $showAttention = in_array('attention', $dashboardSections, true);
    $hasTodayEntries = ($showHabits && $todayHabits->isNotEmpty())
        || ($showTodayTasks && $todayTasks->isNotEmpty())
        || ($showAttention && ($attentionItems->isNotEmpty() || (! $showTodayTasks && $overdueTasks->isNotEmpty())));
@endphp

<section class="surface-card dashboard-panel dashboard-today-card p-4 sm:p-5" aria-labelledby="today-heading">
    <header class="concept-card-header">
        <div class="concept-heading mb-0">
            <x-icon name="home" />
            <div>
                <h2 id="today-heading" class="text-lg font-semibold">Hari ini</h2>
                <p class="mt-1 text-sm text-muted">Mulai dari kebiasaan dan tugas yang paling penting.</p>
            </div>
        </div>
    </header>

    @if (! $hasTodayEntries)
        <div class="dashboard-empty-state" role="status">
            <span class="cute-row-icon tone-sun"><x-icon name="spark" class="h-6 w-6" /></span>
            <div>
                <p class="font-semibold">Hari ini masih lapang</p>
                <p class="mt-1 text-sm text-muted">Tambahkan satu hal kecil untuk memulai harimu.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('user.tasks.create') }}" class="dashboard-action dashboard-action-primary"><x-icon name="tambah" class="h-4 w-4" />Tambah tugas</a>
                    <a href="{{ route('user.habits.create', ['preset' => 0]) }}" class="dashboard-action dashboard-action-secondary"><x-icon name="hb" class="h-4 w-4" />Tambah kebiasaan</a>
                </div>
            </div>
        </div>
    @endif

    @if ($showHabits)
        <section class="dashboard-today-group" aria-labelledby="habits-heading">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-icon name="hb" /><h3 id="habits-heading" class="text-base font-semibold">Kebiasaan hari ini</h3></div>
                <a href="{{ route('user.habits.index') }}" class="dashboard-action dashboard-action-secondary"><x-icon name="hb" class="h-4 w-4" />Lihat semua</a>
            </div>
            @if ($todayHabits->isNotEmpty())
                @foreach ($todayHabits as $habit)
                    <div class="concept-item flex-wrap">
                        <span class="cute-row-icon tone-orange"><x-icon :text="$habit->title" :override="$habit->icon" fallback="hb" class="h-6 w-6" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="break-words font-medium">{{ $habit->title }}</p>
                            @if ($habit->goal_value)<p class="text-sm">Target {{ $habit->goal_value }} {{ $habit->goal_unit }}</p>@endif
                        </div>
                        @if ($habit->today_log?->status === \App\Enums\HabitLogStatus::Done)
                            <form method="POST" action="{{ route('user.habits.check-in.cancel', $habit) }}" data-optimistic-action="cancel-habit-checkin">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="log_date" value="{{ $today }}">
                                <x-button class="dashboard-action dashboard-action-secondary">Batalkan catatan</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('user.habits.check-in', $habit) }}" class="flex shrink-0 gap-2" data-optimistic-action="habit-checkin" data-offline-queue data-offline-queue-label="Centang: {{ $habit->title }}">
                                @csrf
                                <input type="hidden" name="log_date" value="{{ $today }}">
                                <input type="hidden" name="status" value="done">
                                @if($habit->goal_value)<input type="hidden" name="value" value="{{ $habit->goal_value }}">@endif
                                <x-button class="dashboard-action dashboard-action-primary"><x-icon name="spark" class="h-4 w-4" />Selesaikan hari ini</x-button>
                            </form>
                        @endif
                    </div>
                @endforeach
            @elseif ($hasTodayEntries)
                <p class="dashboard-inline-empty">Tidak ada kebiasaan terjadwal hari ini.</p>
            @endif
        </section>
    @endif

    @if ($showTodayTasks)
        <section class="dashboard-today-group" aria-labelledby="today-tasks-heading">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-icon name="cl" /><h3 id="today-tasks-heading" class="text-base font-semibold">Jadwal hari ini</h3></div>
                <a href="{{ route('user.tasks.index', ['due' => 'today']) }}" class="dashboard-action dashboard-action-secondary"><x-icon name="tk" class="h-4 w-4" />Lihat semua tugas</a>
            </div>
            @if ($todayFocusTasks->isNotEmpty())
                @foreach ($todayFocusTasks as $task)
                    @include('user.partials.dashboard.task-row', ['task' => $task, 'timezone' => auth()->user()->timezone, 'showDate' => false, 'isOverdue' => (bool) $task->dashboard_is_overdue])
                @endforeach
            @elseif ($hasTodayEntries)
                <div class="dashboard-inline-empty">
                    <p class="font-medium">Belum ada jadwal untuk hari ini.</p>
                    <a href="{{ route('user.tasks.create') }}" class="dashboard-action-link mt-2"><x-icon name="tambah" class="h-5 w-5" />Tambah tugas</a>
                </div>
            @endif
        </section>
    @endif

    @if ($showAttention)
        <section class="dashboard-today-group" aria-labelledby="today-attention-heading">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-icon name="notifikasi" /><h3 id="today-attention-heading" class="text-base font-semibold">Perlu perhatian</h3></div>
                <a href="{{ route('user.dashboard', ['tab' => 'attention']) }}#attention-heading" class="dashboard-action dashboard-action-secondary">Lihat semua</a>
            </div>
            @include('user.partials.dashboard.attention-list', ['showOverdue' => ! $showTodayTasks])
        </section>
    @endif
</section>
