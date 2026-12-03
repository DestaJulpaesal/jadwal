@extends('layouts.user')

@section('title', 'Hari ini')

@section('content')
    <div class="dashboard-page mx-auto max-w-6xl">
        @php
            $attentionTab = request('tab') === 'attention';
        @endphp
        @if (! $attentionTab && $showOnboarding)
            <section class="surface-card mb-5 border-primary-200 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div><h2 class="text-lg font-semibold">Mulai dari mana?</h2><p class="mt-1 text-sm text-muted">Selesaikan tiga langkah ini untuk menyiapkan ruang harianmu.</p></div>
                    <form method="POST" action="{{ route('user.onboarding.dismiss') }}">@csrf<x-button class="dashboard-action dashboard-action-quiet">Tutup panduan</x-button></form>
                </div>
                <ol class="mt-4 grid gap-3 sm:grid-cols-3">
                    @foreach ($onboardingSteps as $index => $step)
                        <li>
                            <a href="{{ $step['url'] }}" class="flex min-h-14 items-center gap-3 rounded-lg border border-line p-3 font-medium hover:bg-gray-50">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $step['completed'] ? 'bg-success text-white' : 'bg-gray-100 text-muted' }}" role="img" aria-label="{{ $step['completed'] ? 'Selesai' : 'Belum selesai' }}">
                                    @if ($step['completed'])
                                        <x-icon name="selesai" class="h-4 w-4" />
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <span>{{ $step['label'] }}</span>
                                <span class="sr-only">{{ $step['completed'] ? 'Selesai' : 'Belum selesai' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
        <section class="surface-card concept-hero cute-hero dashboard-wide p-5 sm:p-6" aria-label="Ringkasan hari ini">
            <span class="cute-hero-bubble">Mulai dari yang kecil!</span>
            <svg class="concept-hero-mascot stk bobf" viewBox="0 0 110 100" aria-hidden="true"><use href="#mascot" /></svg>
            <svg class="concept-hero-spark stk" viewBox="0 0 24 24" aria-hidden="true"><use href="#spark" /></svg>
            <p class="k">{{ now(auth()->user()->timezone)->translatedFormat('l, j F') }}</p>
            <h1 class="mt-1 break-words text-3xl sm:text-4xl">Halo,<br>{{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}!</h1>
            <p class="dashboard-hero-note">Pilih satu hal penting, lalu mulai dengan langkah kecil.</p>
            <div class="concept-stats {{ in_array('finance', $dashboardSections, true) ? '' : 'concept-stats-inline' }}">
                <div class="concept-stat tone-mint"><x-concept-icon name="tk" class="concept-stat-icon" /><span class="concept-stat-label-top">Tugas</span><b>{{ $incompleteTodayTasks }}</b><span>{{ __('ui.dashboard.incomplete_today') }}</span></div>
                <div class="concept-stat tone-orange" data-habit-completion-progress data-completed="{{ $doneHabits }}" data-total="{{ $todayHabits->count() }}">
                    <x-concept-icon name="fl" class="concept-stat-icon" /><span class="concept-stat-label-top">Kebiasaan</span>
                    <b><span data-habit-completion-count>{{ $doneHabits }}</span>/{{ $todayHabits->count() }}</b><span>kebiasaan</span>
                </div>
                @if (in_array('finance', $dashboardSections, true))
                    <div class="concept-stat concept-stat-finance tone-violet">
                        <x-concept-icon name="wl" class="concept-stat-icon" /><span class="concept-stat-label-top">Dompet</span>
                        <b data-private>{{ rupiah($totalBalance) }}</b>
                        <div class="concept-stat-label">
                            <span>saldo</span>
                            <x-button type="button" class="privacy-toggle privacy-toggle-stat" data-privacy-toggle aria-label="Sembunyikan nominal" aria-pressed="false">
                                <x-concept-icon name="lk" />
                            </x-button>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        @include('user.partials.home-subnav')

        @if (! $attentionTab && session('schedule_conflicts'))
            <x-alert type="warning" class="dashboard-wide mb-5">
                <p class="font-semibold">Tugas tersimpan, tetapi waktunya bertabrakan dengan jadwal berikut:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach (session('schedule_conflicts') as $conflict)
                        <li>{{ $conflict['title'] }} ({{ $conflict['starts_at'] }}–{{ $conflict['ends_at'] }})</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($attentionTab)
        <section id="attention-heading" class="surface-card dashboard-panel scroll-mt-24 p-5" aria-labelledby="attention-title">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-concept-icon name="bl" /><h2 id="attention-title">Perlu perhatian</h2></div>
                <p class="text-sm">Yang perlu dibereskan lebih dulu.</p>
            </div>
            @if ($overdueTasks->isEmpty() && $attentionItems->isEmpty())
                <p class="text-sm">Tidak ada yang perlu dikejar sekarang. Hari ini bisa dimulai dengan tenang.</p>
            @else
                <ul>
                    @foreach ($overdueTasks as $task)
                        <li class="concept-item flex-wrap">
                            <span class="cute-row-icon tone-pink"><x-concept-icon name="bl" class="h-6 w-6" /></span>
                            <span class="min-w-0 flex-1 break-words"><b>{{ $task->title }}</b><span class="block text-sm">Tugas terlambat</span></span>
                            <a href="{{ route('user.tasks.edit', $task) }}" class="dashboard-action dashboard-action-secondary">Atur tugas</a>
                        </li>
                    @endforeach
                    @foreach ($attentionItems as $item)
                        <li class="concept-item flex-wrap">
                            <span class="cute-row-icon tone-sun"><x-concept-icon name="bl" class="h-6 w-6" /></span>
                            <span class="min-w-0 flex-1 break-words"><b>{{ $item['title'] }}</b><span class="block text-sm">{{ $item['status'] }}</span></span>
                            <a href="{{ $item['url'] }}" class="dashboard-action dashboard-action-secondary">Lihat detail</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        @endif

        @if (! $attentionTab && in_array('habits', $dashboardSections, true))
        <section class="surface-card dashboard-panel p-5" aria-labelledby="habits-heading">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-concept-icon name="fl" /><h2 id="habits-heading" class="text-lg font-semibold">Kebiasaan hari ini</h2></div>
                <a href="{{ route('user.habits.index') }}" class="dashboard-action dashboard-action-secondary"><x-concept-icon name="fl" class="h-4 w-4" />Lihat semua</a>
            </div>
            @forelse ($todayHabits as $habit)
                <div class="concept-item flex-wrap">
                    <span class="cute-row-icon tone-orange"><x-concept-icon name="fl" class="h-6 w-6" /></span>
                    <div class="min-w-0 flex-1"><p class="break-words font-medium">{{ $habit->title }}</p>@if($habit->goal_value)<p class="text-sm">Target {{ $habit->goal_value }} {{ $habit->goal_unit }}</p>@endif</div>
                    @if ($habit->today_log?->status === \App\Enums\HabitLogStatus::Done)
                        <form method="POST" action="{{ route('user.habits.check-in.cancel', $habit) }}" data-optimistic-action="cancel-habit-checkin">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="log_date" value="{{ $today }}">
                            <x-button class="dashboard-action dashboard-action-secondary">Batalkan catatan</x-button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('user.habits.check-in', $habit) }}" class="flex shrink-0 gap-2" data-optimistic-action="habit-checkin">
                            @csrf
                            <input type="hidden" name="log_date" value="{{ $today }}">
                            <input type="hidden" name="status" value="done">
                            @if($habit->goal_value)<input type="hidden" name="value" value="{{ $habit->goal_value }}">@endif
                            <x-button class="dashboard-action dashboard-action-primary"><x-concept-icon name="spark" class="h-4 w-4" />Selesaikan hari ini</x-button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="border-t border-line py-4">
                    <p class="font-medium">Tidak apa-apa. Mulai lagi hari ini.</p>
                    <a href="{{ route('user.habits.create', ['preset' => 0]) }}" class="dashboard-action-link mt-2"><x-concept-icon name="fl" class="h-5 w-5" />Mulai kebiasaan pertama</a>
                </div>
            @endforelse
        </section>
        @endif

        @if (! $attentionTab && in_array('today_tasks', $dashboardSections, true))
        <section class="surface-card dashboard-panel p-5">
            <div class="concept-card-header">
                <div class="concept-heading mb-0"><x-concept-icon name="cl" /><div><h2 class="text-lg font-semibold">Jadwal hari ini</h2><p class="mt-1 text-sm">Agenda yang sudah tiba atau akan dimulai hari ini.</p></div></div>
                <a href="{{ route('user.tasks.index', ['due' => 'today']) }}" class="dashboard-action dashboard-action-secondary"><x-concept-icon name="tk" class="h-4 w-4" />Lihat semua tugas</a>
            </div>
            @if ($todayTasks->isNotEmpty())
                @foreach ($todayTasks as $task)
                @php
                    $startsAt = $task->starts_at?->timezone(auth()->user()->timezone);
                    $endsAt = $task->ends_at?->timezone(auth()->user()->timezone);
                    $dueDate = $task->due_date?->timezone(auth()->user()->timezone);
                @endphp
                <article class="concept-item flex-col items-start sm:flex-row sm:items-center">
                    <span class="cute-row-icon tone-mint"><x-concept-icon name="tk" class="h-6 w-6" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="break-words font-semibold">{{ $task->title }}</h3>
                            <x-task-priority-badge :priority="$task->priority" />
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                            @if ($task->category)
                                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $task->category->displayColor() }}" aria-hidden="true"></span>{{ $task->category->name }}</span>
                            @else
                                <span>{{ __('ui.money.uncategorized') }}</span>
                            @endif
                            <span>{{ $task->status->name ?? __('ui.task_status.no_status') }}</span>
                            <span>
                                @if ($startsAt)
                                    {{ $startsAt->format('H:i') }}@if ($endsAt)–{{ $endsAt->format('H:i') }}@endif
                                @elseif ($dueDate)
                                    {{ __('ui.agenda.due') }} {{ $dueDate->format('H:i') }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <x-task-actions :task="$task" />
                </article>
                @endforeach
            @else
                <div class="concept-item flex-col items-start py-4">
                    <p class="font-medium">Belum ada jadwal untuk hari ini.</p>
                    <p class="mt-1 text-sm text-muted">Tambahkan tugas agar rencanamu mudah diingat.</p>
                    <a href="{{ route('user.tasks.create') }}" class="dashboard-action-link mt-3"><x-concept-icon name="spark" class="h-5 w-5" />Tambah tugas pertama</a>
                </div>
            @endif
        </section>
        @endif

        @if (! $attentionTab && in_array('upcoming', $dashboardSections, true))
            <section class="surface-card dashboard-panel p-5">
                <div class="concept-heading"><x-concept-icon name="moon" /><h2 class="text-lg font-semibold">7 hari mendatang</h2></div>
                <p class="mt-1 text-sm text-muted">Lihat tugas yang akan datang agar bisa menyiapkan waktu.</p>
                @forelse ($upcomingTasks as $task)
                    @php
                        $startsAt = $task->starts_at?->timezone(auth()->user()->timezone);
                        $endsAt = $task->ends_at?->timezone(auth()->user()->timezone);
                        $dueDate = $task->due_date?->timezone(auth()->user()->timezone);
                    @endphp
                    <article class="concept-item flex-col items-start sm:flex-row sm:items-center">
                        <span class="cute-row-icon tone-sky"><x-concept-icon name="cl" class="h-6 w-6" /></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="break-words font-medium">{{ $task->title }}</h3>
                                <x-task-priority-badge :priority="$task->priority" />
                            </div>
                            <p class="mt-1 text-sm text-muted">
                                {{ ($startsAt ?? $dueDate)?->translatedFormat('j M Y') }}
                                @if ($startsAt)
                                    · {{ $startsAt->format('H:i') }}@if ($endsAt)–{{ $endsAt->format('H:i') }}@endif
                                @elseif ($dueDate)
                                    · {{ __('ui.agenda.due') }} {{ $dueDate->format('H:i') }}
                                @endif
                            </p>
                        </div>
                        <x-task-actions :task="$task" />
                    </article>
                @empty
                    <div class="mt-4 border-t border-line py-4"><p class="font-medium">Belum ada tugas dalam 7 hari mendatang.</p><p class="mt-1 text-sm text-muted">Tugas baru akan muncul di sini setelah kamu menambahkannya.</p><a href="{{ route('user.tasks.create') }}" class="dashboard-action-link mt-3">Tambah tugas baru</a></div>
                @endforelse
            </section>
        @endif

        @if (! $attentionTab && in_array('goals', $dashboardSections, true))
        <section class="surface-card dashboard-panel p-5" aria-labelledby="goals-summary-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="concept-heading mb-0"><x-concept-icon name="star" /><div><h2 id="goals-summary-heading" class="text-lg font-semibold">Target aktif</h2><p class="mt-1 text-sm text-muted">Langkah yang sedang kamu kejar.</p></div></div>
                <a href="{{ route('user.goals.index') }}" class="dashboard-action-link">Kelola target</a>
            </div>
            <div class="mt-4">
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
                    <p class="border-t border-line pt-4 text-sm text-muted">Belum ada target aktif. <a href="{{ route('user.goals.index') }}" class="font-semibold underline">Tambah target</a></p>
                @endforelse
            </div>
        </section>
        @endif

        @if (! $attentionTab && in_array('finance', $dashboardSections, true))
        <section class="surface-card dashboard-panel p-5" aria-labelledby="money-summary-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="concept-heading mb-0"><x-concept-icon name="wl" /><div><h2 id="money-summary-heading" class="text-lg font-semibold">Ringkasan uang bulan ini</h2><p class="mt-1 text-sm text-muted">Saldo dihitung dari dompet dan catatan uangmu.</p></div></div>
                <a href="{{ route('user.money.index') }}" class="dashboard-action-link">Buka ringkasan</a>
            </div>
            <div class="money-summary-grid dashboard-money-summary mt-4">
                <article class="concept-stat"><b data-private>{{ rupiah($totalBalance) }}</b><span>saldo semua dompet</span></article>
                <article class="concept-stat"><b data-private>{{ rupiah($monthlySummary['income']) }}</b><span>pemasukan</span></article>
                <article class="concept-stat"><b data-private>{{ rupiah($monthlySummary['expense']) }}</b><span>pengeluaran</span></article>
                <article class="concept-stat"><b data-private>{{ rupiah($monthlySummary['net']) }}</b><span>sisa</span></article>
            </div>
        </section>
        @endif

    </div>
@endsection