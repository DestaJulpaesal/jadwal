@php
    $mascot = \App\Support\MascotMood::for(
        $todayHabits->count(),
        $doneHabits,
        $overdueTasks->count(),
        now(auth()->user()->timezone)->hour,
    );
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');
@endphp

<section class="surface-card concept-hero cute-hero dashboard-hero-compact" aria-label="Ringkasan hari ini" data-mascot data-mascot-mood="{{ $mascot['mood'] }}">
    <x-icon name="spark" class="mascot-fx mascot-fx-sparkle" />
    <x-icon name="drop" class="mascot-fx mascot-fx-sweat" />
    <x-icon name="moon" class="mascot-fx mascot-fx-zzz" />
    <x-icon name="mascot" class="concept-hero-mascot stk bobf" />
    <x-icon name="spark" class="concept-hero-spark stk" />
    <p class="k">{{ now(auth()->user()->timezone)->translatedFormat('l, j F') }}</p>
    <h1>Halo, {{ $firstName }}!</h1>
    <p class="dashboard-hero-note">{{ $mascot['message'] }}</p>
    <div class="dashboard-hero-stats" aria-label="Ringkasan aktivitas">
        @if (in_array('today_tasks', $dashboardSections, true))
            <span><x-icon name="tk" class="h-4 w-4" />{{ $incompleteTodayTasks }} {{ __('ui.dashboard.incomplete_today') }}</span>
        @endif
        @if (in_array('habits', $dashboardSections, true))
            <span data-habit-completion-progress data-completed="{{ $doneHabits }}" data-total="{{ $todayHabits->count() }}">
                <x-icon name="hb" class="h-4 w-4" /><span data-habit-completion-count>{{ $doneHabits }}</span>/{{ $todayHabits->count() }} kebiasaan
            </span>
        @endif
        @if (in_array('finance', $dashboardSections, true))
            <span class="dashboard-hero-finance">
                <x-icon name="wl" class="h-4 w-4" /><span data-private>{{ rupiah($totalBalance) }}</span>
                <x-button type="button" class="privacy-toggle privacy-toggle-stat" data-privacy-toggle aria-label="Sembunyikan nominal" aria-pressed="false">
                    <x-icon name="lk" />
                </x-button>
            </span>
        @endif
    </div>
</section>
