<?php

namespace App\Http\Controllers\User;

use App\Enums\HabitFrequency;
use App\Enums\HabitLogStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveHabitRequest;
use App\Models\Category;
use App\Models\Habit;
use App\Support\Db as DatabaseTransaction;
use App\Support\Feedback;
use App\Support\UserClock;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HabitController extends Controller
{
    public function index(Request $request, UserClock $clock)
    {
        $this->authorize('viewAny', Habit::class);
        $today = $clock->date($request->user());
        $statusOptions = [
            'active' => __('ui.habit.status.active'),
            'upcoming' => __('ui.habit.status.upcoming'),
            'ended' => __('ui.habit.status.ended'),
            'archived' => __('ui.habit.status.archived'),
        ];
        $status = $request->validate([
            'status' => ['nullable', Rule::in(array_keys($statusOptions))],
        ])['status'] ?? 'active';
        $query = $request->user()->habits()->with('logs')->orderBy('title');

        match ($status) {
            'active' => $query
                ->whereNull('archived_at')
                ->where('starts_on', '<=', $today)
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today)),
            'upcoming' => $query
                ->whereNull('archived_at')
                ->where('starts_on', '>', $today),
            'ended' => $query
                ->whereNull('archived_at')
                ->whereNotNull('ends_on')
                ->where('ends_on', '<', $today),
            'archived' => $query->whereNotNull('archived_at'),
            default => abort(422),
        };

        $habits = $query->get()
            ->map(function (Habit $habit) use ($today, $request) {
                $logs = $habit->logs->mapWithKeys(fn ($log) => [
                    $log->log_date->toDateString() => $log->status->value,
                ])->all();
                $streakCalculator = app(\App\Services\HabitStreakCalculator::class);
                $weekStartsAt = $request->user()->week_starts_on === 'sunday'
                    ? \Carbon\CarbonImmutable::SUNDAY
                    : \Carbon\CarbonImmutable::MONDAY;
                $habit->setAttribute('statistics', $streakCalculator->statistics(
                    $habit->frequency,
                    $habit->starts_on->toDateString(),
                    $habit->weekdays,
                    $habit->weekly_target,
                    $logs,
                    \Illuminate\Support\Carbon::parse($today),
                    $weekStartsAt
                ));
                if ($habit->frequency === HabitFrequency::WeeklyCount && $habit->weekly_target) {
                    $habit->setAttribute('week_progress', $streakCalculator->weeklyProgress(
                        $habit->starts_on->toDateString(),
                        (int) $habit->weekly_target,
                        $logs,
                        \Illuminate\Support\Carbon::parse($today),
                        $weekStartsAt
                    ));
                }
                $habit->setAttribute('today_log', $habit->logs->first(
                    fn ($log) => $log->log_date->toDateString() === $today
                ));

                return $habit;
            });

        return view('user.habits.index', compact('habits', 'today', 'status', 'statusOptions'));
    }

    public function create(Request $request, UserClock $clock)
    {
        $this->authorize('create', Habit::class);

        $quickAdd = $request->session()->pull('quick_add.prefill');
        if (! is_array($quickAdd) || ($quickAdd['user_id'] ?? null) !== $request->user()->id || ($quickAdd['kind'] ?? null) !== 'habit') {
            $quickAdd = null;
        }
        $presets = config('presets.habits');
        $preset = $request->query('preset');
        $values = is_numeric($preset) && array_key_exists((int) $preset, $presets)
            ? $presets[(int) $preset]
            : ['frequency' => HabitFrequency::Daily->value, 'starts_on' => $clock->date($request->user())];
        if ($quickAdd) {
            $weekdayNumbers = [
                'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4,
                'friday' => 5, 'saturday' => 6, 'sunday' => 7,
            ];
            $frequency = $quickAdd['frequency'];
            $weekdays = match ($frequency) {
                'weekdays' => [1, 2, 3, 4, 5],
                'weekly' => isset($quickAdd['weekday']) ? [$weekdayNumbers[$quickAdd['weekday']]] : null,
                default => null,
            };
            $values = [
                ...$values,
                'title' => $quickAdd['title'],
                'frequency' => match ($frequency) {
                    'weekly' => $weekdays === null ? HabitFrequency::WeeklyCount->value : HabitFrequency::Weekdays->value,
                    'weekdays' => HabitFrequency::Weekdays->value,
                    default => HabitFrequency::Daily->value,
                },
                'weekdays' => $weekdays,
                'weekly_target' => $frequency === 'weekly' && $weekdays === null ? 1 : null,
                'preferred_time' => $quickAdd['time'],
                'schedule_times' => $quickAdd['time'] && $weekdays
                    ? array_fill_keys($weekdays, $quickAdd['time'])
                    : null,
            ];
        }

        return view('user.habits.create', [
            'habit' => new Habit($values),
            'categories' => Category::query()->orderBy('name')->get(),
            'today' => $clock->date($request->user()),
        ]);
    }

    public function store(SaveHabitRequest $request)
    {
        $data = $this->normalizeFrequencyData($request->validated());
        $request->user()->habits()->create($data);

        return Feedback::success(redirect()->route('user.habits.index'), __('ui.feedback.habit_created'));
    }

    public function edit(Request $request, Habit $habit, UserClock $clock)
    {
        $this->authorize('update', $habit);

        return view('user.habits.edit', [
            'habit' => $habit,
            'categories' => Category::query()->orderBy('name')->get(),
            'today' => $clock->date($request->user()),
        ]);
    }

    public function update(SaveHabitRequest $request, Habit $habit)
    {
        $this->authorize('update', $habit);
        $data = $this->normalizeFrequencyData($request->validated());
        $habit->update($data);

        return Feedback::success(redirect()->route('user.habits.index'), __('ui.feedback.habit_updated'));
    }

    public function checkIn(Request $request, Habit $habit, UserClock $clock)
    {
        $this->authorize('update', $habit);
        $data = $request->validate([
            'log_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_column(HabitLogStatus::cases(), 'value'))],
            'value' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'performed_at' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $today = $clock->date($request->user());
        abort_if(
            $habit->archived_at
                || $habit->starts_on->toDateString() > $today
                || ($habit->ends_on && $habit->ends_on->toDateString() < $today),
            422,
            __('ui.feedback.habit_not_active')
        );
        $date = $data['log_date'] ?? $today;
        abort_if($date > $today, 422, __('ui.feedback.habit_date_future'));
        abort_if($date < \Illuminate\Support\Carbon::parse($today)->subDays(7)->toDateString(), 422, __('ui.feedback.habit_date_too_old'));
        abort_if($date < $habit->starts_on->toDateString(), 422, __('ui.feedback.habit_date_before_start'));
        abort_if($habit->ends_on && $date > $habit->ends_on->toDateString(), 422, __('ui.feedback.habit_already_ended'));
        if ($habit->frequency === HabitFrequency::Weekdays) {
            abort_unless(in_array(\Illuminate\Support\Carbon::parse($date)->dayOfWeekIso, array_map('intval', $habit->weekdays ?? []), true), 422, __('ui.feedback.habit_not_scheduled'));
        }

        $created = DatabaseTransaction::immediate(function () use ($request, $habit, $date, $data): bool {
            $log = $request->user()->habitLogs()->withTrashed()->firstOrNew([
                'habit_id' => $habit->id,
                'log_date' => $date,
            ]);
            $created = ! $log->exists || $log->trashed();
            if ($log->trashed()) {
                $log->restore();
            }
            $log->fill([
                'status' => $data['status'],
                'value' => $data['value'] ?? ($data['status'] === HabitLogStatus::Done->value ? $habit->goal_value : null),
                'duration_minutes' => $data['status'] === HabitLogStatus::Done->value ? ($data['duration_minutes'] ?? null) : null,
                'performed_at' => $data['status'] === HabitLogStatus::Done->value ? ($data['performed_at'] ?? null) : null,
                'note' => $data['note'] ?? null,
            ]);
            $log->save();

            return $created;
        });

        if ($request->expectsJson()) {
            $response = [
                'message' => __('ui.feedback.habit_logged'),
                'status' => $data['status'],
            ];
            if ($created) {
                $response['undo'] = [
                    'label' => 'Urungkan',
                    'url' => route('user.habits.check-in.cancel', $habit),
                    'method' => 'DELETE',
                    'fields' => [['name' => 'log_date', 'value' => $date]],
                ];
            }

            return response()->json($response);
        }

        return Feedback::success(back(), __('ui.feedback.habit_logged'));
    }

    public function cancelCheckIn(Request $request, Habit $habit, UserClock $clock)
    {
        $this->authorize('update', $habit);
        abort_if($habit->archived_at !== null, 404);
        $date = $request->validate(['log_date' => ['required', 'date_format:Y-m-d']])['log_date'];
        $today = $clock->date($request->user());
        abort_if(
            $date < \Illuminate\Support\Carbon::parse($today)->subDays(7)->toDateString(),
            422,
            __('ui.feedback.habit_date_too_old')
        );
        abort_if($date > $today, 422, __('ui.feedback.habit_date_future'));
        abort_if($date < $habit->starts_on->toDateString(), 422, __('ui.feedback.habit_date_before_start'));
        $log = $request->user()->habitLogs()
            ->where('habit_id', $habit->id)
            ->where('log_date', $date)
            ->firstOrFail();
        $log->delete();
        $undoAction = [
            'label' => 'Urungkan',
            'url' => route('user.habits.logs.restore', [$habit->id, $log->id]),
            'method' => 'POST',
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.feedback.habit_log_cancelled'),
                'status' => 'cancelled',
                'undo' => $undoAction,
            ]);
        }

        return Feedback::success(back(), __('ui.feedback.habit_log_cancelled'), $undoAction);
    }

    public function restoreCheckIn(Request $request, int $habitId, int $logId, UserClock $clock)
    {
        $habit = $request->user()->habits()->findOrFail($habitId);
        $this->authorize('update', $habit);
        $log = $request->user()->habitLogs()
            ->withTrashed()
            ->where('habit_id', $habit->id)
            ->findOrFail($logId);
        abort_unless($log->trashed(), 404);
        abort_if(
            $request->user()->habitLogs()
                ->where('habit_id', $habit->id)
                ->where('log_date', $log->log_date->toDateString())
                ->exists(),
            409,
            __('ui.feedback.habit_log_already_restored')
        );

        $today = $clock->date($request->user());
        abort_if($log->log_date->toDateString() > $today, 422, __('ui.feedback.habit_date_future'));
        abort_if(
            $log->log_date->toDateString() < \Illuminate\Support\Carbon::parse($today)->subDays(7)->toDateString()
                || $log->log_date->toDateString() < $habit->starts_on->toDateString(),
            422,
            __('ui.feedback.habit_date_too_old')
        );

        DatabaseTransaction::immediate(function () use ($request, $log): void {
            $lockedLog = $request->user()->habitLogs()
                ->withTrashed()
                ->lockForUpdate()
                ->findOrFail($log->id);
            abort_unless($lockedLog->trashed(), 404);
            $lockedLog->restore();
        });

        return Feedback::success(back(), __('ui.feedback.habit_log_restored'));
    }

    public function archive(Habit $habit)
    {
        $this->authorize('update', $habit);
        abort_if($habit->archived_at !== null, 404);
        $habit->update(['archived_at' => now()]);

        return Feedback::success(redirect()->route('user.habits.index'), __('ui.feedback.habit_archived'));
    }

    public function restore(Request $request, int $habitId)
    {
        $habit = $request->user()->habits()->withTrashed()->findOrFail($habitId);
        $this->authorize('update', $habit);
        if ($habit->trashed()) {
            $habit->restore();

            return Feedback::success(back(), __('ui.feedback.record_restored'));
        }
        abort_unless($habit->archived_at !== null, 404);
        $habit->update(['archived_at' => null]);

        return Feedback::success(redirect()->route('user.habits.index'), __('ui.feedback.record_restored'));
    }

    public function destroy(Habit $habit)
    {
        $this->authorize('delete', $habit);
        abort_unless($habit->archived_at !== null, 404);
        DatabaseTransaction::immediate(fn () => $habit->delete());

        return Feedback::success(
            redirect()->route('user.habits.index'),
            __('ui.feedback.record_deleted'),
            [
                'label' => 'Urungkan',
                'url' => route('user.habits.restore', $habit->id),
                'method' => 'POST',
            ]
        );
    }

    private function normalizeFrequencyData(array $data): array
    {
        $frequency = HabitFrequency::from($data['frequency']);
        $data['weekdays'] = $frequency === HabitFrequency::Weekdays ? array_map('intval', $data['weekdays']) : null;
        $data['weekly_target'] = $frequency === HabitFrequency::WeeklyCount ? (int) $data['weekly_target'] : null;
        $data['schedule_times'] = $frequency === HabitFrequency::Weekdays
            ? collect($data['schedule_times'] ?? [])->filter()->mapWithKeys(fn ($time, $day) => [(int) $day => $time])->all()
            : null;
        if (($data['goal_unit'] ?? null) === 'other') {
            $data['goal_unit'] = trim($data['goal_unit_other'] ?? '');
        }
        unset($data['goal_unit_other']);

        return $data;
    }
}
