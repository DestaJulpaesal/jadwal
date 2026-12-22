<?php

namespace App\Services;

use App\Enums\TaskPriority;
use App\Models\Category;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskBackupService
{
    private const FORMAT = 'jadwal-task-backup';

    private const VERSION = 1;

    public function download(User $user): StreamedResponse
    {
        $filename = 'cadangan-jadwal-'.now($user->timezone)->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($user): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new \RuntimeException('Task backup output stream could not be opened.');
            }

            try {
                $header = json_encode([
                    'format' => self::FORMAT,
                    'version' => self::VERSION,
                    'exported_at' => now($user->timezone)->toIso8601String(),
                    'timezone' => $user->timezone,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                $this->writeBytes($stream, substr($header, 0, -1).',"tasks":[');

                $taskUuids = $user->tasks()->withTrashed()->pluck('client_uuid', 'id')->all();

                $tasks = $user->tasks()
                    ->withTrashed()
                    ->with([
                        'category' => fn ($query) => $query->withTrashed()->where(function ($query) use ($user): void {
                            $query->whereNull('user_id')->orWhere('user_id', $user->id);
                        }),
                        'status',
                    ])
                    ->orderBy('id')
                    ->lazyById(500);

                $first = true;
                foreach ($tasks as $task) {
                    if (! $first) {
                        $this->writeBytes($stream, ',');
                    }
                    $this->write($stream, $this->exportTask($task, $user, $taskUuids));
                    $first = false;
                }

                $this->writeBytes($stream, ']}');
            } finally {
                fclose($stream);
            }
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function restore(User $user, UploadedFile $file): int
    {
        try {
            $data = json_decode($file->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'backup' => __('ui.export.backup_invalid_json'),
            ]);
        }

        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT || ($data['version'] ?? null) !== self::VERSION) {
            throw ValidationException::withMessages([
                'backup' => __('ui.export.backup_invalid_format'),
            ]);
        }

        $validated = Validator::make($data, [
            'format' => ['required', 'in:'.self::FORMAT],
            'version' => ['required', 'integer', 'in:'.self::VERSION],
            'exported_at' => ['required', 'date'],
            'timezone' => ['required', 'timezone'],
            'tasks' => ['required', 'array', 'max:10000'],
            'tasks.*' => ['required', 'array:client_uuid,title,description,priority,due_date,starts_at,ends_at,completed_at,status,category,recurrence,recurrence_days,recurrence_until,recurrence_anchor_day,occurrence_date,recurrence_parent_uuid,reminder_minutes_before,deleted_at'],
            'tasks.*.client_uuid' => ['required', 'uuid', 'distinct'],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.description' => ['present', 'nullable', 'string', 'max:10000'],
            'tasks.*.priority' => ['required', 'string', 'in:low,medium,high'],
            'tasks.*.due_date' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s'],
            'tasks.*.starts_at' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s'],
            'tasks.*.ends_at' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s'],
            'tasks.*.completed_at' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s'],
            'tasks.*.status' => ['present', 'nullable', 'string', 'max:255'],
            'tasks.*.category' => ['present', 'nullable', 'array:name,color'],
            'tasks.*.category.name' => ['required_with:tasks.*.category', 'string', 'max:255'],
            'tasks.*.category.color' => ['nullable', 'string', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'tasks.*.recurrence' => ['required', 'string', 'in:none,daily,weekly,monthly'],
            'tasks.*.recurrence_days' => ['present', 'nullable', 'array', 'max:7'],
            'tasks.*.recurrence_days.*' => ['integer', 'between:1,7'],
            'tasks.*.recurrence_until' => ['present', 'nullable', 'date_format:Y-m-d'],
            'tasks.*.recurrence_anchor_day' => ['present', 'nullable', 'integer', 'between:1,31'],
            'tasks.*.occurrence_date' => ['present', 'nullable', 'date_format:Y-m-d'],
            'tasks.*.recurrence_parent_uuid' => ['present', 'nullable', 'uuid'],
            'tasks.*.reminder_minutes_before' => ['present', 'nullable', 'integer', 'in:0,15,30,60,1440,10080'],
            'tasks.*.deleted_at' => ['present', 'nullable', 'date_format:Y-m-d\TH:i:s'],
        ], [
            'tasks.max' => __('ui.export.backup_too_many_tasks'),
            'tasks.*.client_uuid.distinct' => __('ui.export.backup_duplicate_task'),
        ])->validate();

        $this->validateTaskRelationships($validated['tasks']);

        return DB::transaction(function () use ($user, $validated): int {
            $statuses = $this->resolveStatuses($validated['tasks']);
            $categories = $this->resolveCategories($user, $validated['tasks']);
            $imported = [];

            foreach ($validated['tasks'] as $row) {
                $task = $user->tasks()->withTrashed()->updateOrCreate(
                    ['client_uuid' => $row['client_uuid']],
                    $this->taskAttributes($row, $validated['timezone'], $statuses, $categories)
                );
                $imported[$row['client_uuid']] = $task;
            }

            foreach ($validated['tasks'] as $row) {
                $task = $imported[$row['client_uuid']];
                $parent = $row['recurrence_parent_uuid'] === null
                    ? null
                    : $imported[$row['recurrence_parent_uuid']];

                if ($task->recurrence_parent_id !== $parent?->id) {
                    $task->recurrence_parent_id = $parent?->id;
                    $task->save();
                }

                if ($row['deleted_at'] !== null && ! $task->trashed()) {
                    $task->delete();
                } elseif ($row['deleted_at'] === null && $task->trashed()) {
                    $task->restore();
                }
            }

            return count($imported);
        });
    }

    private function exportTask(Task $task, User $user, array $taskUuids): array
    {
        return [
            'client_uuid' => $task->client_uuid,
            'title' => $task->title,
            'description' => $task->description,
            'priority' => $task->priority->value,
            'due_date' => $this->localDateTime($task->due_date, $user->timezone),
            'starts_at' => $this->localDateTime($task->starts_at, $user->timezone),
            'ends_at' => $this->localDateTime($task->ends_at, $user->timezone),
            'completed_at' => $this->localDateTime($task->completed_at, $user->timezone),
            'status' => $task->status?->name,
            'category' => $task->category === null ? null : [
                'name' => $task->category->name,
                'color' => $task->category->displayColor(),
            ],
            'recurrence' => $task->recurrence,
            'recurrence_days' => $task->recurrence_days,
            'recurrence_until' => $task->recurrence_until?->toDateString(),
            'recurrence_anchor_day' => $task->recurrence_anchor_day,
            'occurrence_date' => $task->occurrence_date?->toDateString(),
            'recurrence_parent_uuid' => $task->recurrence_parent_id === null
                ? null
                : ($taskUuids[$task->recurrence_parent_id] ?? null),
            'reminder_minutes_before' => $task->reminder_minutes_before,
            'deleted_at' => $this->localDateTime($task->deleted_at, $user->timezone),
        ];
    }

    private function taskAttributes(array $row, string $timezone, array $statuses, array $categories): array
    {
        $statusId = $row['status'] === null ? null : ($statuses[$row['status']] ?? null);
        if ($row['status'] !== null && $statusId === null) {
            throw ValidationException::withMessages([
                'backup' => __('ui.export.backup_unknown_status', ['status' => $row['status']]),
            ]);
        }

        $categoryKey = $row['category'] === null ? null : mb_strtolower($row['category']['name'], 'UTF-8');

        return [
            'task_status_id' => $statusId,
            'category_id' => $categoryKey === null ? null : $categories[$categoryKey],
            'title' => $row['title'],
            'description' => $row['description'],
            'priority' => TaskPriority::from($row['priority']),
            'due_date' => $this->utcDateTime($row['due_date'], $timezone),
            'starts_at' => $this->utcDateTime($row['starts_at'], $timezone),
            'ends_at' => $this->utcDateTime($row['ends_at'], $timezone),
            'completed_at' => $this->utcDateTime($row['completed_at'], $timezone),
            'recurrence' => $row['recurrence'],
            'recurrence_days' => $row['recurrence_days'],
            'recurrence_until' => $row['recurrence_until'],
            'recurrence_anchor_day' => $row['recurrence_anchor_day'],
            'occurrence_date' => $row['occurrence_date'],
            'reminder_minutes_before' => $row['reminder_minutes_before'],
        ];
    }

    private function resolveStatuses(array $tasks): array
    {
        $names = collect($tasks)->pluck('status')->filter()->unique()->values();
        $statuses = TaskStatus::query()->whereIn('name', $names)->pluck('id', 'name')->all();

        foreach ($names as $name) {
            if (! array_key_exists($name, $statuses)) {
                throw ValidationException::withMessages([
                    'backup' => __('ui.export.backup_unknown_status', ['status' => $name]),
                ]);
            }
        }

        return $statuses;
    }

    private function resolveCategories(User $user, array $tasks): array
    {
        $categories = Category::withTrashed()
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
            ->get()
            ->sortBy(fn (Category $category) => [
                $category->trashed() ? 1 : 0,
                (int) $category->user_id === (int) $user->id ? 0 : 1,
            ]);
        $resolved = [];

        foreach ($tasks as $row) {
            if ($row['category'] === null) {
                continue;
            }

            $name = $row['category']['name'];
            $key = mb_strtolower($name, 'UTF-8');
            if (isset($resolved[$key])) {
                continue;
            }

            $category = $categories->first(
                fn (Category $candidate) => mb_strtolower($candidate->name, 'UTF-8') === $key
                    && ! $candidate->trashed()
            );

            if ($category === null) {
                $category = new Category([
                    'name' => $name,
                    'color' => $row['category']['color'] ?? null,
                ]);
                $category->user()->associate($user);
                $category->save();
                $categories->push($category);
            }

            $resolved[$key] = $category->id;
        }

        return $resolved;
    }

    private function validateTaskRelationships(array $tasks): void
    {
        $tasksByUuid = array_column($tasks, null, 'client_uuid');

        foreach ($tasks as $index => $row) {
            $parentUuid = $row['recurrence_parent_uuid'];
            if ($parentUuid !== null && (
                $parentUuid === $row['client_uuid']
                || ! isset($tasksByUuid[$parentUuid])
                || $tasksByUuid[$parentUuid]['recurrence_parent_uuid'] !== null
            )) {
                throw ValidationException::withMessages([
                    'backup' => __('ui.export.backup_invalid_parent', ['number' => $index + 1]),
                ]);
            }
            if (count($row['recurrence_days'] ?? []) !== count(array_unique($row['recurrence_days'] ?? [], SORT_REGULAR))) {
                throw ValidationException::withMessages([
                    'backup' => __('ui.export.backup_duplicate_weekday', ['number' => $index + 1]),
                ]);
            }
            if ($row['recurrence'] === 'weekly' && empty($row['recurrence_days'])) {
                throw ValidationException::withMessages([
                    'backup' => __('ui.export.backup_weekly_days_required', ['number' => $index + 1]),
                ]);
            }
            if ($row['starts_at'] !== null && $row['ends_at'] !== null
                && CarbonImmutable::parse($row['ends_at'])->lt(CarbonImmutable::parse($row['starts_at']))) {
                throw ValidationException::withMessages([
                    'backup' => __('ui.export.backup_invalid_time_range', ['number' => $index + 1]),
                ]);
            }
        }
    }

    private function localDateTime(?DateTimeInterface $value, string $timezone): ?string
    {
        return $value === null
            ? null
            : CarbonImmutable::instance($value)->setTimezone($timezone)->format('Y-m-d\TH:i:s');
    }

    private function utcDateTime(?string $value, string $timezone): ?string
    {
        return $value === null
            ? null
            : CarbonImmutable::parse($value, $timezone)->utc()->format('Y-m-d H:i:s');
    }

    private function write($stream, array $data): void
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->writeBytes($stream, $encoded);
    }

    private function writeBytes($stream, string $contents): void
    {
        $length = strlen($contents);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($stream, substr($contents, $offset));
            if ($written === false || $written === 0) {
                throw new \RuntimeException('A task backup record could not be written.');
            }
            $offset += $written;
        }
    }
}
