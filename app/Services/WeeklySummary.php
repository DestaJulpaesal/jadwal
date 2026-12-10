<?php

namespace App\Services;

use App\Enums\HabitLogStatus;
use App\Enums\TransactionType;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WeeklySummary
{
    public function __construct(
        private readonly GoalProgress $goalProgress
    ) {}

    public function forUser(User $user, ?Carbon $today = null): array
    {
        $today ??= Carbon::now($user->timezone);
        $weekStartsAt = $user->week_starts_on === 'sunday' ? Carbon::SUNDAY : Carbon::MONDAY;
        $start = $today->copy()->timezone($user->timezone)->startOfDay()->startOfWeek($weekStartsAt)->subWeek();
        $end = $start->copy()->addDays(7)->subSecond();

        $completedTasks = $user->tasks()
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->whereNull('deleted_at')
            ->count();
        $overdueTasks = $user->tasks()
            ->whereNull('completed_at')
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('due_date', [$start->copy()->utc(), $end->copy()->utc()])
                    ->orWhereBetween('starts_at', [$start->copy()->utc(), $end->copy()->utc()]);
            })
            ->whereNull('deleted_at')
            ->count();

        $habitLogs = $user->habitLogs()
            ->whereBetween('log_date', [$start->toDateString(), $end->toDateString()])
            ->get();
        $habitDone = $habitLogs->where('status', HabitLogStatus::Done)->count();
        $habitSkipped = $habitLogs->where('status', HabitLogStatus::Skipped)->count();

        $income = (int) DB::table('transactions')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->where('type', TransactionType::Income->value)
            ->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
        $expense = (int) DB::table('transactions')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->where('type', TransactionType::Expense->value)
            ->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $activeGoals = $user->goals()
            ->where('status', 'active')
            ->orderBy('due_on')
            ->limit(3)
            ->get();
        $goalSummary = $activeGoals->map(function (Goal $goal) {
            $goal->loadMissing(['updates', 'wallet', 'habit', 'user']);
            $current = $this->goalProgress->current($goal);
            $percent = $this->goalProgress->percent($goal, $current);

            return [
                'title' => $goal->title,
                'percent' => $percent,
            ];
        })->all();

        $insight = $completedTasks >= 5
            ? 'Produktivitasmu kuat minggu ini.'
            : ($habitDone >= 5
                ? 'Konsistensi kebiasaanmu jadi pencapaian utama minggu ini.'
                : 'Mulai lagi perlahan, satu tindakan kecil tetap berarti.');

        return [
            'start' => $start,
            'end' => $end,
            'completed_tasks' => $completedTasks,
            'overdue_tasks' => $overdueTasks,
            'habit_done' => $habitDone,
            'habit_skipped' => $habitSkipped,
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
            'goals' => $goalSummary,
            'insight' => $insight,
        ];
    }
}
