<?php

namespace App\Http\Controllers\User;

use App\Enums\TaskPriority;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkTaskRequest;
use App\Http\Requests\SaveTaskRequest;
use App\Models\Category;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;
use App\Services\TaskCompletion;
use App\Services\TaskListQuery;
use App\Services\TaskRecurrence;
use App\Services\TaskBulkOperations;
use App\Support\Db as DatabaseTransaction;
use App\Support\Feedback;
use App\Support\UserClock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\URL;

class TaskController extends Controller
{
    public function __construct(
        private TaskCompletion $taskCompletion,
        private TaskListQuery $taskListQuery,
        private TaskRecurrence $taskRecurrence,
        private TaskBulkOperations $taskBulkOperations,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Task::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_id' => ['nullable', 'integer', 'exists:task_statuses,id'],
            'due' => ['nullable', Rule::in(['today', 'upcoming', 'overdue', 'none'])],
            'schedule' => ['nullable', Rule::in(['unscheduled'])],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->whereNull('deleted_at')->where(function ($query) use ($request) {
                        $query->whereNull('user_id')->orWhere('user_id', $request->user()->id);
                    })
                ),
            ],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'sort' => ['nullable', Rule::in(['due', 'created', 'title', 'priority'])],
        ]);
        $list = $this->taskListQuery->paginate($request->user(), $filters);
        $categories = $this->availableCategories($request->user());

        return view('user.tasks.index', [
            ...$list,
            'categories' => $categories,
            'filters' => $filters,
            'deletedTaskCount' => $request->user()->tasks()->onlyTrashed()->count(),
        ]);
    }

    public function trash(Request $request)
    {
        $this->authorize('viewAny', Task::class);

        $tasks = $request->user()->tasks()
            ->onlyTrashed()
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('user.tasks.trash', compact('tasks'));
    }

    public function create(Request $request, UserClock $clock)
    {
        $this->authorize('create', Task::class);
        $selectedDate = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ])['date'] ?? null;
        $quickAdd = $request->session()->pull('quick_add.prefill');
        if (! is_array($quickAdd)
            || ($quickAdd['user_id'] ?? null) !== $request->user()->id
            || ! in_array($quickAdd['kind'] ?? null, ['task', 'calendar'], true)) {
            $quickAdd = null;
        }
        $defaultDate = $selectedDate ?? $quickAdd['date'] ?? null;
        $quickAddStartsAt = $quickAdd && $quickAdd['time']
            ? ($defaultDate ?? $clock->date($request->user())).'T'.$quickAdd['time']
            : null;

        return view('user.tasks.create', [
            ...$this->formData($request->user()),
            'defaultDate' => $defaultDate,
            'quickAdd' => $quickAdd,
            'quickAddStartsAt' => $quickAddStartsAt,
        ]);
    }

    public function store(SaveTaskRequest $request)
    {
        $validated = $this->normalizeRecurrence($request->validated(), $request->user());
        $validated = $this->normalizeScheduleTimes($validated, $request->user());
        $statusId = $validated['task_status_id'] ?? null;
        $completedAt = $this->taskCompletion->forStatusTransition(
            false,
            $this->isCompletedStatus($statusId),
            null
        );

        $result = DatabaseTransaction::immediate(function () use ($validated, $request, $completedAt): array {
            $category = $this->resolveCategory($validated, $request);

            $attributes = [
                'category_id' => $category?->id,
                'task_status_id' => $validated['task_status_id'] ?? null,
                'priority' => $validated['priority'] ?? TaskPriority::Medium,
                'completed_at' => $completedAt,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'reminder_minutes_before' => $validated['reminder_minutes_before'] ?? null,
                'recurrence' => $validated['recurrence'],
                'recurrence_days' => $validated['recurrence_days'],
                'recurrence_until' => $validated['recurrence_until'],
                'recurrence_anchor_day' => $validated['recurrence_anchor_day'],
                'client_uuid' => $validated['client_uuid'] ?? null,
            ];
            $task = ! empty($validated['client_uuid'])
                ? $request->user()->tasks()->withTrashed()->createOrFirst(
                    ['client_uuid' => $validated['client_uuid']],
                    $attributes
                )
                : $request->user()->tasks()->create($attributes);

            $recurrenceStopReason = null;
            if ($task->wasRecentlyCreated && $completedAt !== null) {
                if ($this->taskRecurrence->createNext($task, $request->user()) === null) {
                    $recurrenceStopReason = $this->taskRecurrence->stopReason($task, $request->user());
                }
            }

            return [
                'task' => $task,
                'recurrence_stop_reason' => $recurrenceStopReason,
                'created' => $task->wasRecentlyCreated,
            ];
        });
        $task = $result['task'];
        $message = $result['created']
            ? ($this->recurrenceStopMessage($result['recurrence_stop_reason'], $task) ?? __('ui.feedback.task_created'))
            : __('ui.feedback.task_created');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return Feedback::success(
            redirect()->route('user.tasks.index')->with('schedule_conflicts', $this->scheduleConflicts($task)),
            $message
        );
    }

    public function edit(Task $task)
    {
        $this->authorize('update', $task);

        return view('user.tasks.edit', array_merge($this->formData($task->user), compact('task')));
    }

    public function conflictCheck(Request $request)
    {
        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'exclude_task_id' => ['nullable', 'integer'],
        ]);

        $timezone = $request->user()->timezone;
        $startsAt = Carbon::parse($validated['starts_at'], $timezone)->timezone('UTC');
        $endsAt = Carbon::parse($validated['ends_at'], $timezone)->timezone('UTC');
        $durationMinutes = max(1, $startsAt->diffInMinutes($endsAt));

        $taskQuery = $request->user()->tasks()
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);

        if (! empty($validated['exclude_task_id'])) {
            $taskQuery->whereKeyNot($validated['exclude_task_id']);
        }

        $conflicts = $taskQuery
            ->orderBy('starts_at')
            ->limit(5)
            ->get(['id', 'title', 'starts_at', 'ends_at'])
            ->map(fn (Task $task) => [
                'title' => $task->title,
                'starts_at' => $task->starts_at->timezone($timezone)->format('d/m/Y H:i'),
                'ends_at' => $task->ends_at->timezone($timezone)->format('d/m/Y H:i'),
            ])
            ->all();

        $localStart = Carbon::parse($validated['starts_at'], $timezone);
        $dayStart = $localStart->copy()->startOfDay()->timezone('UTC');
        $dayEnd = $dayStart->copy()->addDay();
        $occupiedQuery = $request->user()->tasks()
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart);

        if (! empty($validated['exclude_task_id'])) {
            $occupiedQuery->whereKeyNot($validated['exclude_task_id']);
        }

        $occupied = $occupiedQuery
            ->orderBy('starts_at')
            ->get(['starts_at', 'ends_at'])
            ->map(fn (Task $task) => [
                'start' => $task->starts_at->timestamp,
                'end' => $task->ends_at->timestamp,
            ])
            ->all();

        $searchStart = $localStart->copy()->startOfDay()->addHours(8)->timezone('UTC');
        $searchEnd = $searchStart->copy()->addHours(14);
        $suggestions = [];
        for ($candidate = $searchStart->copy(); $candidate->copy()->addMinutes($durationMinutes)->lte($searchEnd); $candidate->addMinutes(30)) {
            $candidateEnd = $candidate->copy()->addMinutes($durationMinutes);
            $overlaps = collect($occupied)->contains(fn (array $interval) =>
                $candidate->timestamp < $interval['end'] && $candidateEnd->timestamp > $interval['start']
            );
            if (! $overlaps) {
                $distance = abs($candidate->timestamp - $startsAt->timestamp);
                $suggestions[] = [
                    'distance' => $distance,
                    'starts_at' => $candidate->timezone($timezone)->format('Y-m-d\TH:i'),
                    'ends_at' => $candidateEnd->timezone($timezone)->format('Y-m-d\TH:i'),
                    'label' => $candidate->timezone($timezone)->format('d/m/Y H:i').' - '.$candidateEnd->timezone($timezone)->format('H:i'),
                ];
            }
        }

        usort($suggestions, fn (array $a, array $b) => $a['distance'] <=> $b['distance']);
        $suggestions = array_map(
            fn (array $suggestion) => [
                'starts_at' => $suggestion['starts_at'],
                'ends_at' => $suggestion['ends_at'],
                'label' => $suggestion['label'],
            ],
            array_slice($suggestions, 0, 3)
        );

        return response()->json([
            'conflicts' => $conflicts,
            'suggestions' => $suggestions,
        ]);
    }

    public function update(SaveTaskRequest $request, Task $task)
    {
        $validated = $this->normalizeRecurrence($request->validated(), $request->user(), $task);
        $baseUpdatedAt = $validated['base_updated_at'] ?? null;
        unset($validated['base_updated_at']);
        $validated = $this->normalizeScheduleTimes($validated, $request->user());
        $isCompleted = $this->isCompletedStatus($validated['task_status_id'] ?? null);

        $updateResult = DatabaseTransaction::immediate(function () use ($validated, $baseUpdatedAt, $request, $task, $isCompleted): array {
            $task = $request->user()->tasks()->lockForUpdate()->findOrFail($task->id);
            if (is_string($baseUpdatedAt) && $baseUpdatedAt !== '' && $task->updated_at) {
                if (! Carbon::parse($baseUpdatedAt)->equalTo($task->updated_at)) {
                    return [
                        'conflict' => true,
                        'recurrence_stop_reason' => null,
                    ];
                }
            }

            $wasCompleted = $task->status()->where('is_completed', true)->exists();
            $completedAt = $this->taskCompletion->forStatusTransition($wasCompleted, $isCompleted, $task->completed_at);
            $category = $this->resolveCategory($validated, $request);

            $task->update([
                'category_id' => $category?->id,
                'task_status_id' => $validated['task_status_id'] ?? null,
                'priority' => $validated['priority'] ?? $task->priority,
                'completed_at' => $completedAt,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'reminder_minutes_before' => $validated['reminder_minutes_before'] ?? null,
                'recurrence' => $validated['recurrence'],
                'recurrence_days' => $validated['recurrence_days'],
                'recurrence_until' => $validated['recurrence_until'],
                'recurrence_anchor_day' => $validated['recurrence_anchor_day'],
            ]);

            if (! $wasCompleted && $isCompleted) {
                $completedTask = $task->fresh();
                if ($this->taskRecurrence->createNext($completedTask, $request->user()) === null) {
                    return [
                        'conflict' => false,
                        'recurrence_stop_reason' => $this->taskRecurrence->stopReason($completedTask, $request->user()),
                    ];
                }
            }

            return [
                'conflict' => false,
                'recurrence_stop_reason' => null,
            ];
        });

        if ($updateResult['conflict']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Tugas berubah dari perangkat lain. Muat ulang halaman dan tinjau perbedaannya sebelum mencoba lagi.',
                    'conflict' => true,
                ], 409);
            }

            return Feedback::error(back(), 'Tugas berubah dari perangkat lain. Muat ulang halaman dan tinjau perbedaannya sebelum mencoba lagi.');
        }

        $recurrenceStopReason = $updateResult['recurrence_stop_reason'];
        $message = $this->recurrenceStopMessage($recurrenceStopReason, $task)
            ?? __('ui.feedback.task_updated');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return Feedback::success(
            redirect()->route('user.tasks.index')->with('schedule_conflicts', $this->scheduleConflicts($task->refresh())),
            $message
        );
    }

    public function move(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'base_updated_at' => ['nullable', 'date'],
        ]);
        $user = $request->user();
        abort_if($task->user_id !== $user->id, 404);

        $targetDate = Carbon::createFromFormat('Y-m-d', $data['date'], $user->timezone)->startOfDay();
        abort_unless($targetDate->year >= 2000 && $targetDate->year <= 2100, 422);

        $previous = DatabaseTransaction::immediate(function () use ($task, $user, $targetDate, $data): array {
            $locked = $user->tasks()->lockForUpdate()->findOrFail($task->id);
            $baseUpdatedAt = $data['base_updated_at'] ?? null;
            if (is_string($baseUpdatedAt) && $baseUpdatedAt !== '' && $locked->updated_at) {
                if (! Carbon::parse($baseUpdatedAt)->equalTo($locked->updated_at)) {
                    return ['conflict' => true, 'previous_date' => null];
                }
            }

            $previousStartsAt = $locked->starts_at
                ? $locked->starts_at->timezone($user->timezone)
                : null;
            $previousDueDate = $locked->due_date
                ? $locked->due_date->timezone($user->timezone)
                : null;
            $previousDate = ($previousStartsAt ?? $previousDueDate)?->toDateString();

            if ($previousStartsAt) {
                $newStartsAt = $previousStartsAt->copy()
                    ->setDate($targetDate->year, $targetDate->month, $targetDate->day);
                $durationSeconds = $locked->ends_at
                    ? $locked->ends_at->getTimestamp() - $locked->starts_at->getTimestamp()
                    : 0;
                $newEndsAt = $locked->ends_at
                    ? $newStartsAt->copy()->addSeconds($durationSeconds)
                    : null;
                $locked->update([
                    'starts_at' => $newStartsAt->utc()->format('Y-m-d H:i:s'),
                    'ends_at' => $newEndsAt?->utc()->format('Y-m-d H:i:s'),
                ]);
            } elseif ($previousDueDate) {
                $newDueDate = $previousDueDate->copy()
                    ->setDate($targetDate->year, $targetDate->month, $targetDate->day);
                $locked->update([
                    'due_date' => $newDueDate->utc()->format('Y-m-d H:i:s'),
                ]);
            } else {
                return ['conflict' => true, 'previous_date' => null];
            }

            return ['conflict' => false, 'previous_date' => $previousDate];
        });

        if ($previous['conflict']) {
            if ($previous['previous_date'] === null && $task->starts_at === null && $task->due_date === null) {
                $message = 'Tugas ini belum dijadwalkan. Tambahkan waktu atau jatuh tempo dulu.';
            } else {
                $message = 'Tugas berubah dari perangkat lain. Muat ulang kalender lalu coba lagi.';
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'conflict' => true], 409);
            }

            return Feedback::error(back(), $message);
        }

        $previousDate = $previous['previous_date'];
        $undo = [
            'label' => 'Urungkan',
            'url' => route('user.tasks.move', $task),
            'method' => 'PATCH',
            'fields' => [
                ['name' => 'date', 'value' => $previousDate],
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Jadwal dipindahkan ke '.$targetDate->translatedFormat('j M Y').'.',
                'date' => $data['date'],
                'undo' => $undo,
                'conflicts' => $this->scheduleConflicts($task->refresh()),
            ]);
        }

        return Feedback::success(
            redirect()->route('user.calendar'),
            'Jadwal dipindahkan ke '.$targetDate->translatedFormat('j M Y').'.',
            $undo
        );
    }

    public function complete(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $completedStatus = TaskStatus::where('is_completed', true)->first();

        if (! $completedStatus) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('ui.feedback.task_status_missing')], 422);
            }

            return Feedback::error(back(), __('ui.feedback.task_status_missing'));
        }

        $result = DatabaseTransaction::immediate(function () use ($task, $request, $completedStatus): array {
            $task = $request->user()->tasks()->lockForUpdate()->findOrFail($task->id);

            if ($task->status()->where('is_completed', true)->exists()) {
                return ['already_completed' => true, 'previous_status_id' => null];
            }

            $previousStatusId = $task->task_status_id;
            $task->update([
                'task_status_id' => $completedStatus->id,
                'completed_at' => $this->taskCompletion->forStatusTransition(false, true, null),
            ]);
            $completedTask = $task->fresh();
            $nextTask = $this->taskRecurrence->createNext($completedTask, $request->user());

            return [
                'already_completed' => false,
                'previous_status_id' => $previousStatusId,
                'recurrence_stop_reason' => $nextTask === null
                    ? $this->taskRecurrence->stopReason($completedTask, $request->user())
                    : null,
            ];
        });

        if ($result['already_completed']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('ui.feedback.task_already_completed')]);
            }

            return Feedback::info(back(), __('ui.feedback.task_already_completed'));
        }

        $message = $this->recurrenceStopMessage($result['recurrence_stop_reason'], $task);
        $undoUrl = URL::temporarySignedRoute(
            'user.tasks.undo-complete',
            now()->addMinutes(10),
            ['task' => $task->id, 'status_id' => $result['previous_status_id']]
        );
        $undoAction = ['label' => 'Urungkan', 'url' => $undoUrl, 'method' => 'PATCH'];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message ?? __('ui.feedback.task_completed'),
                'status' => $completedStatus->name,
                'undo' => $undoAction,
            ]);
        }

        return Feedback::success(back(), $message ?? __('ui.feedback.task_completed'), $undoAction);
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        $this->taskBulkOperations->deleteTaskOnly($task);

        return Feedback::success(
            redirect()->route('user.tasks.index'),
            __('ui.feedback.task_deleted'),
            $this->taskRestoreAction($task->id)
        );
    }

    public function restore(Request $request, int $taskId)
    {
        $task = $request->user()->tasks()->withTrashed()->findOrFail($taskId);
        $this->authorize('restore', $task);
        abort_unless($task->trashed(), 404);

        DatabaseTransaction::immediate(
            fn () => $request->user()->tasks()
                ->withTrashed()
                ->whereKey($task->id)
                ->lockForUpdate()
                ->firstOrFail()
                ->restore()
        );

        return Feedback::success(
            $request->query('from') === 'trash'
                ? redirect()->route('user.tasks.trash')
                : redirect()->route('user.tasks.index'),
            __('ui.feedback.task_restored')
        );
    }

    public function restoreMany(Request $request)
    {
        $taskIds = $request->validate([
            'task_ids' => ['required', 'array', 'min:1', 'max:50'],
            'task_ids.*' => ['required', 'integer', 'distinct'],
        ])['task_ids'];

        DatabaseTransaction::immediate(function () use ($request, $taskIds): void {
            $tasks = $request->user()->tasks()
                ->withTrashed()
                ->whereIn('id', $taskIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_unless($tasks->count() === count($taskIds), 404);

            foreach ($tasks as $task) {
                $this->authorize('restore', $task);
                abort_unless($task->trashed(), 404);
                $task->restore();
            }
        });

        return Feedback::success(
            redirect()->route('user.tasks.index'),
            __('ui.feedback.task_restored')
        );
    }

    public function undoComplete(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $statusId = $request->query('status_id');

        if ($statusId !== null && ! ctype_digit((string) $statusId)) {
            abort(404);
        }

        $restored = DatabaseTransaction::immediate(function () use ($request, $task, $statusId): bool {
            $task = $request->user()->tasks()->lockForUpdate()->findOrFail($task->id);
            if (! $task->status()->where('is_completed', true)->exists()) {
                return false;
            }

            $status = $statusId === null
                ? null
                : TaskStatus::query()->whereKey($statusId)->where('is_completed', false)->first();
            $status ??= TaskStatus::query()->where('is_completed', false)->orderBy('id')->first();

            $task->update([
                'task_status_id' => $status?->id,
                'completed_at' => null,
            ]);

            return true;
        });

        if (! $restored) {
            return Feedback::info(
                redirect()->route('user.tasks.index'),
                __('ui.feedback.task_not_completed')
            );
        }

        return Feedback::success(
            redirect()->route('user.tasks.index'),
            __('ui.feedback.task_completion_undone')
        );
    }

    public function destroySeries(Task $task)
    {
        $this->authorize('delete', $task);
        $this->taskBulkOperations->destroySeries(auth()->user(), $task);

        return Feedback::success(
            redirect()->route('user.tasks.index'),
            __('ui.feedback.task_recurrence_stopped')
        );
    }

    public function bulk(BulkTaskRequest $request)
    {
        $validated = $request->validated();
        $user = $request->user();
        $taskIds = array_map('intval', $validated['task_ids']);
        $action = $validated['action'];
        $result = $this->taskBulkOperations->apply(
            $user,
            $taskIds,
            $action,
            $validated['task_status_id'] ?? null
        );

        if ($result['status_missing']) {
            return Feedback::error(
                redirect()->route('user.tasks.index'),
                __('ui.feedback.task_status_missing')
            );
        }

        $message = $action === 'delete'
            ? __('ui.feedback.task_bulk_deleted')
            : __('ui.feedback.task_bulk_updated');
        $undoAction = null;
        if ($action === 'delete' && $result['deleted_task_ids'] !== []) {
            $undoAction = count($result['deleted_task_ids']) === 1
                ? $this->taskRestoreAction($result['deleted_task_ids'][0])
                : [
                    'label' => 'Urungkan',
                    'url' => route('user.tasks.restore-many'),
                    'method' => 'POST',
                    'fields' => array_map(
                        static fn (int $taskId): array => ['name' => 'task_ids[]', 'value' => $taskId],
                        $result['deleted_task_ids']
                    ),
                ];
        }
        if ($result['recurrence_stop_reasons'] !== []) {
            $message .= ' '.__('ui.feedback.task_bulk_recurrence_stopped', [
                'count' => count($result['recurrence_stop_reasons']),
            ]);
        }

        return Feedback::success(
            redirect()->route('user.tasks.index'),
            $message,
            $undoAction
        );
    }

    private function formData(User $user): array
    {
        return [
            'categories' => $this->availableCategories($user),
            'statuses' => TaskStatus::orderBy('name')->get(),
            'recurrenceOptions' => [
                'none' => __('ui.task.recurrence.none'),
                'daily' => __('ui.task.recurrence.daily'),
                'weekly' => __('ui.task.recurrence.weekly'),
                'monthly' => __('ui.task.recurrence.monthly'),
            ],
            'weekdays' => [
                1 => __('ui.weekdays.monday_short'),
                2 => __('ui.weekdays.tuesday_short'),
                3 => __('ui.weekdays.wednesday_short'),
                4 => __('ui.weekdays.thursday_short'),
                5 => __('ui.weekdays.friday_short'),
                6 => __('ui.weekdays.saturday_short'),
                7 => __('ui.weekdays.sunday_short'),
            ],
        ];
    }

    private function recurrenceStopMessage(?string $reason, Task $task): ?string
    {
        return match ($reason) {
            'missing_weekdays' => __('ui.feedback.task_recurrence_missing_weekdays'),
            'end_date' => __('ui.feedback.task_recurrence_end_date', [
                'date' => $task->recurrence_until?->translatedFormat('j M Y') ?? '',
            ]),
            'invalid_schedule' => __('ui.feedback.task_recurrence_unavailable'),
            default => null,
        };
    }

    private function taskRestoreAction(int $taskId): array
    {
        return [
            'label' => 'Urungkan',
            'url' => route('user.tasks.restore', $taskId),
            'method' => 'POST',
        ];
    }

    private function availableCategories(User $user)
    {
        return Category::query()
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
            ->orderBy('name')
            ->get();
    }

    private function normalizeRecurrence(array $validated, User $user, ?Task $task = null): array
    {
        $recurrence = $validated['recurrence'] ?? $task->recurrence ?? 'none';
        $validated['recurrence'] = $recurrence;

        if ($recurrence === 'weekly') {
            $validated['recurrence_days'] = $validated['recurrence_days'] ?? $task->recurrence_days ?? [];
        } else {
            $validated['recurrence_days'] = null;
        }

        $validated['recurrence_until'] = $recurrence === 'none'
            ? null
            : (array_key_exists('recurrence_until', $validated)
                ? $validated['recurrence_until']
                : $task?->recurrence_until?->toDateString());
        $validated['recurrence_anchor_day'] = $recurrence === 'monthly'
            ? $this->monthlyAnchorDay($validated, $task, $user)
            : null;

        return $validated;
    }

    private function monthlyAnchorDay(array $validated, ?Task $task, User $user): int
    {
        foreach (['starts_at', 'due_date'] as $field) {
            if (! empty($validated[$field])) {
                return Carbon::parse($validated[$field], $user->timezone)->day;
            }
        }

        if ($task?->recurrence_anchor_day) {
            return $task->recurrence_anchor_day;
        }

        foreach ([$task?->starts_at, $task?->due_date] as $dateTime) {
            if ($dateTime) {
                return Carbon::instance($dateTime)->timezone($user->timezone)->day;
            }
        }

        return Carbon::now($user->timezone)->day;
    }

    private function isCompletedStatus(?int $statusId): bool
    {
        return $statusId !== null
            && TaskStatus::query()->whereKey($statusId)->where('is_completed', true)->exists();
    }

    private function resolveCategory(array $validated, Request $request): ?Category
    {
        if (! empty($validated['category_id'])) {
            $category = Category::query()->findOrFail($validated['category_id']);
            $this->authorize('useForTask', $category);

            return $category;
        }

        return null;
    }

    private function normalizeScheduleTimes(array $validated, User $user): array
    {
        foreach (['due_date', 'starts_at', 'ends_at'] as $field) {
            if (! empty($validated[$field])) {
                $validated[$field] = Carbon::parse($validated[$field], $user->timezone)
                    ->utc()
                    ->format('Y-m-d H:i:s');
            }
        }

        return $validated;
    }

    private function scheduleConflicts(Task $task): array
    {
        if (! $task->starts_at || ! $task->ends_at) {
            return [];
        }

        return $task->user->tasks()
            ->where('id', '!=', $task->id)
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->where('starts_at', '<', $task->ends_at)
            ->where('ends_at', '>', $task->starts_at)
            ->orderBy('starts_at')
            ->limit(5)
            ->get(['title', 'starts_at', 'ends_at'])
            ->map(fn (Task $conflict) => [
                'title' => $conflict->title,
                'starts_at' => $conflict->starts_at->timezone($task->user->timezone)->format('d/m/Y H:i'),
                'ends_at' => $conflict->ends_at->timezone($task->user->timezone)->format('H:i'),
            ])
            ->all();
    }
}
