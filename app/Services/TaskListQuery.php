<?php

namespace App\Services;

use App\Models\TaskStatus;
use App\Models\User;
use App\Support\Like;
use Illuminate\Support\Carbon;

class TaskListQuery
{
    public function paginate(User $user, array $filters): array
    {
        $query = $user->tasks()->with(['category', 'status']);

        if (! empty($filters['search'])) {
            $pattern = '%'.Like::escape($filters['search']).'%';
            $query->where(function ($query) use ($pattern) {
                $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if (! empty($filters['status_id'])) {
            $query->where('task_status_id', $filters['status_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (($filters['schedule'] ?? null) === 'unscheduled') {
            $query->whereNull('starts_at')
                ->whereNull('due_date')
                ->whereDoesntHave('status', fn ($query) => $query->where('is_completed', true));
        }

        $todayStartLocal = Carbon::now($user->timezone)->startOfDay();
        $todayStart = $todayStartLocal->copy()->utc();
        $tomorrowStart = $todayStartLocal->copy()->addDay()->utc();
        $nowUtc = Carbon::now('UTC');

        match ($filters['due'] ?? null) {
            'today' => $query->where('due_date', '>=', $todayStart)
                ->where('due_date', '<', $tomorrowStart),
            'upcoming' => $query->where('due_date', '>=', $tomorrowStart),
            'overdue' => $query
                ->whereDoesntHave('status', fn ($query) => $query->where('is_completed', true))
                ->where(function ($query) use ($nowUtc) {
                    $query->where(fn ($query) => $query->whereNotNull('due_date')->where('due_date', '<', $nowUtc))
                        ->orWhere(fn ($query) => $query->whereNull('due_date')->whereNotNull('ends_at')->where('ends_at', '<', $nowUtc));
                }),
            'none' => $query->whereNull('due_date'),
            default => null,
        };

        $sort = $filters['sort'] ?? 'due';
        $query->orderByRaw('CASE WHEN EXISTS (SELECT 1 FROM task_statuses WHERE task_statuses.id = tasks.task_status_id AND task_statuses.is_completed = 1) THEN 1 ELSE 0 END');
        match ($sort) {
            'created' => $query->orderByDesc('tasks.created_at'),
            'title' => $query->orderBy('tasks.title'),
            'priority' => $query->orderByRaw("CASE tasks.priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
                ->orderByRaw('CASE WHEN tasks.due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('tasks.due_date')
                ->orderByDesc('tasks.created_at'),
            default => $query->orderByRaw('CASE WHEN tasks.due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('tasks.due_date')
                ->orderByDesc('tasks.created_at'),
        };

        $tasks = $query->orderBy('tasks.id')->paginate(10)->withQueryString();
        $statuses = TaskStatus::orderBy('name')->get();
        $completedStatus = $statuses->firstWhere('is_completed', true);
        $counts = $user->tasks()
            ->selectRaw(
                'COUNT(*) AS all_count,
                COALESCE(SUM(CASE WHEN due_date >= ? AND due_date < ? THEN 1 ELSE 0 END), 0) AS today_count,
                COALESCE(SUM(CASE WHEN due_date >= ? THEN 1 ELSE 0 END), 0) AS upcoming_count,
                COALESCE(SUM(CASE
                    WHEN NOT EXISTS (
                        SELECT 1 FROM task_statuses
                        WHERE task_statuses.id = tasks.task_status_id
                            AND task_statuses.is_completed = 1
                    ) AND (
                        (due_date IS NOT NULL AND due_date < ?)
                        OR (due_date IS NULL AND ends_at IS NOT NULL AND ends_at < ?)
                    )
                    THEN 1 ELSE 0
                END), 0) AS overdue_count,
                COALESCE(SUM(CASE WHEN task_status_id = ? THEN 1 ELSE 0 END), 0) AS completed_count',
                [$todayStart, $tomorrowStart, $tomorrowStart, $nowUtc, $nowUtc, $completedStatus->id ?? 0]
            )
            ->first();

        $unscheduledCount = $user->tasks()
            ->whereNull('starts_at')
            ->whereNull('due_date')
            ->whereDoesntHave('status', fn ($query) => $query->where('is_completed', true))
            ->count();

        return [
            'tasks' => $tasks,
            'statuses' => $statuses,
            'taskCounts' => [
                'all' => (int) $counts->all_count,
                'today' => (int) $counts->today_count,
                'upcoming' => (int) $counts->upcoming_count,
                'overdue' => (int) $counts->overdue_count,
                'completed' => (int) $counts->completed_count,
                'unscheduled' => $unscheduledCount,
            ],
            'completedStatus' => $completedStatus,
        ];
    }
}
