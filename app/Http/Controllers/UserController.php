<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Models\Habit;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\DashboardAttention;
use App\Services\GoalProgress;
use App\Services\MonthlySummary;
use App\Services\WeeklySummary;
use App\Services\WalletBalance;
use App\Support\Feedback;
use App\Support\UserClock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(
        Request $request,
        UserClock $clock,
        DashboardAttention $dashboardAttention,
        MonthlySummary $summary,
        WalletBalance $balances,
        GoalProgress $goalProgress,
        WeeklySummary $weeklySummary,
    ) {
        $user = $request->user();
        $today = $clock->date($user);
        $todayStartLocal = Carbon::parse($today, $user->timezone)->startOfDay();
        $weekStartsAt = $user->week_starts_on === 'sunday' ? Carbon::SUNDAY : Carbon::MONDAY;
        $tomorrowStartLocal = $todayStartLocal->copy()->addDay();
        $nextWeekStartLocal = $tomorrowStartLocal->copy()->addDays(7);
        $dashboardSections = $user->dashboard_sections ?? ['attention', 'habits', 'today_tasks', 'upcoming', 'finance', 'goals'];
        $attentionTab = $request->query('tab') === 'attention';
        $showAttention = in_array('attention', $dashboardSections, true) || $attentionTab;
        $showHabits = in_array('habits', $dashboardSections, true);
        $showTodayTasks = in_array('today_tasks', $dashboardSections, true);
        $showUpcoming = in_array('upcoming', $dashboardSections, true);
        $showFinance = in_array('finance', $dashboardSections, true);
        $showGoals = in_array('goals', $dashboardSections, true);
        $todayTasks = $showTodayTasks
            ? $this->tasksInRange(
                $user,
                $todayStartLocal->copy()->utc(),
                $tomorrowStartLocal->copy()->utc()
            )
            : collect();
        $incompleteTodayTasks = $todayTasks
            ->filter(fn ($task) => ! $task->status?->is_completed)
            ->count();
        $upcomingTasks = $showUpcoming
            ? $this->tasksInRange(
                $user,
                $tomorrowStartLocal->copy()->utc(),
                $nextWeekStartLocal->copy()->utc(),
                true
            )
            : collect();
        $todayHabits = $showHabits
            ? $user->habits()->whereNull('archived_at')
                ->where('starts_on', '<=', $today)
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
                ->with(['logs' => fn ($query) => $query->whereBetween(
                    'log_date',
                    [$todayStartLocal->copy()->startOfWeek($weekStartsAt)->toDateString(), $today]
                )])
                ->orderBy('title')
                ->get()
                ->filter(function (Habit $habit) use ($todayStartLocal) {
                    return match ($habit->frequency) {
                        \App\Enums\HabitFrequency::Daily => true,
                        \App\Enums\HabitFrequency::Weekdays => in_array($todayStartLocal->dayOfWeekIso, array_map('intval', $habit->weekdays ?? []), true),
                        \App\Enums\HabitFrequency::WeeklyCount => $habit->logs->filter(
                            fn ($log) => $log->status === \App\Enums\HabitLogStatus::Done
                        )->count() < $habit->weekly_target,
                    };
                })
                ->values()
                ->each(function (Habit $habit) use ($today) {
                    $habit->setAttribute('today_log', $habit->logs->first(
                        fn ($log) => $log->log_date->toDateString() === $today
                    ));
                })
                ->sortBy(fn (Habit $habit) => $habit->today_log?->status === \App\Enums\HabitLogStatus::Done ? 1 : 0)
                ->values()
            : collect();
        $doneHabits = $todayHabits->filter(fn ($habit) => $habit->today_log?->status === \App\Enums\HabitLogStatus::Done)->count();
        $attention = ($showTodayTasks || $showAttention)
            ? $dashboardAttention->forUser(
                $user,
                $today,
                $showFinance && $showAttention,
                $showAttention
            )
            : ['overdueTasks' => collect(), 'attentionItems' => collect(), 'count' => 0];
        $overdueTasks = $attention['overdueTasks'];
        $attentionItems = $attention['attentionItems'];
        if ($showTodayTasks) {
            $overdueTaskIds = $overdueTasks->modelKeys();
            $todayFocusTasks = $overdueTasks->merge($todayTasks)
                ->unique('id')
                ->each(fn ($task) => $task->setAttribute('dashboard_is_overdue', in_array($task->getKey(), $overdueTaskIds, true)))
                ->values();
        } else {
            $todayFocusTasks = collect();
        }
        $monthlySummary = $showFinance ? $summary->forMonth($user, substr($today, 0, 7)) : null;
        $totalBalance = $showFinance
            ? (int) $balances->forUser($user)->sum('calculated_balance')
            : 0;
        $activeGoals = $showGoals
            ? $user->goals()
                ->where('status', \App\Enums\GoalStatus::Active)
                ->with(['updates', 'habit', 'wallet'])
                ->orderBy('due_on')
                ->orderBy('id')
                ->limit(3)
                ->get()
            : collect();
        $activeGoals->each(function (Goal $goal) use ($goalProgress) {
            $current = $goalProgress->current($goal);
            $goal->setAttribute('current_value', $current);
            $goal->setAttribute('progress_percent', $goalProgress->percent($goal, $current));
        });
        $onboardingSteps = [];
        $showOnboarding = false;
        if (! $user->onboarding_dismissed_at) {
            $onboardingSteps = [
                [
                    'label' => 'Tambah tugas pertama',
                    'url' => route('user.tasks.create'),
                    'completed' => $user->tasks()->exists(),
                ],
                [
                    'label' => 'Pilih kebiasaan',
                    'url' => route('user.habits.index'),
                    'completed' => $user->habits()->exists(),
                ],
                [
                    'label' => 'Catat uang pertama',
                    'url' => route('user.money.index', ['section' => 'transactions', 'create' => 'transaction']),
                    'completed' => $user->transactions()->exists(),
                ],
            ];
            $showOnboarding = collect($onboardingSteps)->contains(fn (array $step) => ! $step['completed']);
        }
        $weeklySummary = $weeklySummary->forUser($user, Carbon::parse($today, $user->timezone));

        return view('user.dashboard', compact(
            'todayTasks',
            'todayFocusTasks',
            'upcomingTasks',
            'overdueTasks',
            'incompleteTodayTasks',
            'today',
            'todayHabits',
            'doneHabits',
            'attentionItems',
            'monthlySummary',
            'totalBalance',
            'activeGoals',
            'showOnboarding',
            'onboardingSteps',
            'dashboardSections',
            'weeklySummary'
        ));
    }

    public function dismissOnboarding(Request $request)
    {
        $request->user()->forceFill(['onboarding_dismissed_at' => now()])->save();

        return Feedback::success(back(), __('ui.feedback.onboarding_dismissed'));
    }

    public function restartOnboarding(Request $request)
    {
        $request->user()->forceFill(['onboarding_dismissed_at' => null])->save();

        return Feedback::success(
            redirect()->route('user.dashboard'),
            __('ui.feedback.onboarding_restarted')
        );
    }

    private function tasksInRange(User $user, Carbon $startUtc, Carbon $endUtc, bool $excludeCompleted = false): Collection
    {
        $query = $user->tasks()
            ->with(['category', 'status'])
            ->where(function ($query) use ($startUtc, $endUtc) {
                $query->where('starts_at', '>=', $startUtc)
                    ->where('starts_at', '<', $endUtc)
                    ->orWhere(function ($query) use ($startUtc, $endUtc) {
                        $query->whereNull('starts_at')
                            ->where('due_date', '>=', $startUtc)
                            ->where('due_date', '<', $endUtc);
                    });
            });

        if ($excludeCompleted) {
            $query->whereDoesntHave('status', fn ($query) => $query->where('is_completed', true));
        }

        return $query->get()
            ->sortBy(fn ($task) => ($task->starts_at ?? $task->due_date)->timestamp);
    }

    public function calendar(Request $request, AgendaService $agenda): View
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $user = $request->user();
        $calendarData = $this->calendarData($user, $agenda, $validated['year'] ?? null, $validated['month'] ?? null);

        return view('user.calendar', $calendarData);
    }

    private function calendarData(User $user, AgendaService $agenda, ?int $year = null, ?int $monthNumber = null): array
    {
        $timezone = $user->timezone;
        $now = Carbon::now($timezone);
        $month = Carbon::createFromDate(
            $year ?? $now->year,
            $monthNumber ?? $now->month,
            1,
            $timezone
        )->startOfMonth();
        $weekStartsAt = $user->week_starts_on === 'sunday' ? Carbon::SUNDAY : Carbon::MONDAY;
        $weekEndsAt = ($weekStartsAt + 6) % 7;
        $calendarStart = $month->copy()->startOfWeek($weekStartsAt)->startOfDay();
        $calendarEnd = $month->copy()->endOfMonth()->endOfWeek($weekEndsAt)->endOfDay();
        $rangeStartUtc = $calendarStart->copy()->utc();
        $rangeEndUtc = $calendarEnd->copy()->utc();
        $tasksByDay = $user->tasks()
            ->with(['category', 'status'])
            ->where(function ($query) use ($rangeStartUtc, $rangeEndUtc) {
                $query->whereBetween('starts_at', [$rangeStartUtc, $rangeEndUtc])
                    ->orWhere(function ($query) use ($rangeStartUtc, $rangeEndUtc) {
                        $query->whereNull('starts_at')
                            ->whereBetween('due_date', [$rangeStartUtc, $rangeEndUtc]);
                    });
            })
            ->get()
            ->sortBy(fn ($task) => ($task->starts_at ?? $task->due_date)->timestamp)
            ->groupBy(fn ($task) => ($task->starts_at ?? $task->due_date)->timezone($timezone)->toDateString());
        $calendarAgendaByDay = $agenda->forRange($user, $calendarStart->toDateString(), $calendarEnd->toDateString());
        $unscheduledTaskCount = $user->tasks()
            ->whereNull('starts_at')
            ->whereNull('due_date')
            ->whereDoesntHave('status', fn ($query) => $query->where('is_completed', true))
            ->count();
        $days = collect();

        for ($date = $calendarStart->copy(); $date->lte($calendarEnd); $date->addDay()) {
            $day = $date->copy();
            $days->push([
                'date' => $day,
                'in_month' => $day->month === $month->month,
                'tasks' => $tasksByDay->get($day->toDateString(), collect()),
            ]);
        }

        $weeks = $days->chunk(7);
        $previousMonth = $month->copy()->subMonthNoOverflow();
        $nextMonth = $month->copy()->addMonthNoOverflow();

        return compact('month', 'weeks', 'previousMonth', 'nextMonth', 'calendarAgendaByDay', 'weekStartsAt', 'unscheduledTaskCount');
    }
}
