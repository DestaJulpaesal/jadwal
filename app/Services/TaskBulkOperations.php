<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;
use App\Support\Db as DatabaseTransaction;

class TaskBulkOperations
{
    public function __construct(
        private TaskCompletion $taskCompletion,
        private TaskRecurrence $taskRecurrence,
    ) {}

    public function apply(User $user, array $taskIds, string $action, ?int $statusId = null): array
    {
        $status = $action === 'complete'
            ? TaskStatus::query()->where('is_completed', true)->first()
            : ($action === 'status' ? TaskStatus::query()->findOrFail($statusId) : null);

        if ($action === 'complete' && ! $status) {
            return ['status_missing' => true, 'recurrence_stop_reasons' => []];
        }

        $recurrenceStopReasons = [];
        DatabaseTransaction::immediate(function () use ($user, $taskIds, $action, $status, &$recurrenceStopReasons): void {
            $tasks = $user->tasks()->whereIn('id', $taskIds)->orderBy('id')->lockForUpdate()->get();
            if ($tasks->count() !== count(array_unique($taskIds))) {
                abort(404);
            }

            foreach ($tasks as $task) {
                if ($action === 'delete') {
                    $this->deleteTaskOnly($task, $user, $taskIds);

                    continue;
                }

                $wasCompleted = $task->status()->where('is_completed', true)->exists();
                $isCompleted = $status->is_completed;
                if ($action === 'complete' && $wasCompleted) {
                    continue;
                }

                $task->update([
                    'task_status_id' => $status->id,
                    'completed_at' => $this->taskCompletion->forStatusTransition(
                        $wasCompleted,
                        $isCompleted,
                        $task->completed_at
                    ),
                ]);

                if (! $wasCompleted && $isCompleted) {
                    $completedTask = $task->fresh();
                    if ($this->taskRecurrence->createNext($completedTask, $user) === null) {
                        $reason = $this->taskRecurrence->stopReason($completedTask, $user);
                        if ($reason !== null) {
                            $recurrenceStopReasons[] = $reason;
                        }
                    }
                }
            }
        });

        return ['status_missing' => false, 'recurrence_stop_reasons' => $recurrenceStopReasons];
    }

    public function destroySeries(User $user, Task $task): void
    {
        DatabaseTransaction::immediate(function () use ($user, $task): void {
            $seriesId = $task->recurrence_parent_id ?? $task->id;

            $user->tasks()
                ->where(function ($query) use ($seriesId): void {
                    $query->whereKey($seriesId)->orWhere('recurrence_parent_id', $seriesId);
                })
                ->update([
                    'recurrence' => 'none',
                    'recurrence_days' => null,
                    'recurrence_until' => null,
                ]);

            $user->tasks()->whereKey($task->id)->delete();
        });
    }

    public function deleteTaskOnly(Task $task, User $user, array $beingDeleted = []): void
    {
        if ($task->recurrence_parent_id === null) {
            $nextRoot = $user->tasks()
                ->where('recurrence_parent_id', $task->id)
                ->whereNotIn('id', $beingDeleted)
                ->orderBy('occurrence_date')
                ->orderBy('id')
                ->first();

            if ($nextRoot) {
                $user->tasks()
                    ->where('recurrence_parent_id', $task->id)
                    ->where('id', '!=', $nextRoot->id)
                    ->update(['recurrence_parent_id' => $nextRoot->id]);
                $nextRoot->update(['recurrence_parent_id' => null]);
            }
        }

        $user->tasks()->whereKey($task->id)->delete();
    }
}
