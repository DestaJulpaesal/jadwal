<?php

namespace App\Console\Commands;

use App\Models\Habit;
use App\Models\Obligation;
use App\Models\ReminderDelivery;
use App\Models\Task;
use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class SendScheduledReminders extends Command
{
    protected $signature = 'app:send-scheduled-reminders';

    protected $description = 'Kirim pengingat push tugas, kebiasaan, dan tagihan';

    public function handle(WebPushSender $pushSender): int
    {
        User::query()
            ->where('is_active', true)
            ->where('push_enabled', true)
            ->whereHas('pushSubscriptions')
            ->chunkById(100, function ($users) use ($pushSender) {
                foreach ($users as $user) {
                    $this->sendTaskReminders($user, $pushSender);
                    $this->sendHabitReminders($user, $pushSender);
                    $this->sendObligationReminders($user, $pushSender);
                }
            });

        return self::SUCCESS;
    }

    private function sendTaskReminders(User $user, WebPushSender $pushSender): void
    {
        Task::query()
            ->where('user_id', $user->id)
            ->whereNotNull('reminder_minutes_before')
            ->where(fn ($query) => $query->whereNotNull('starts_at')->orWhereNotNull('due_date'))
            ->with('status')
            ->chunkById(100, function ($tasks) use ($user, $pushSender) {
                foreach ($tasks as $task) {
                    if ($task->status?->is_completed) {
                        continue;
                    }
                    $target = $task->starts_at ?? $task->due_date;
                    if (! $target) {
                        continue;
                    }
                    $scheduled = Carbon::instance($target)->subMinutes((int) $task->reminder_minutes_before);
                    $occurrence = 'task-'.$task->id.'-'.$scheduled->utc()->format('YmdHi');
                    $this->deliver(
                        $user,
                        $pushSender,
                        'task',
                        $task->id,
                        $occurrence,
                        $scheduled,
                        'Pengingat tugas',
                        $task->title,
                        '/dashboard/tasks'
                    );
                }
            });
    }

    private function sendHabitReminders(User $user, WebPushSender $pushSender): void
    {
        $nowLocal = Carbon::now($user->timezone);
        $today = $nowLocal->toDateString();
        $weekday = $nowLocal->dayOfWeekIso;

        Habit::query()
            ->where('user_id', $user->id)
            ->where('reminder_enabled', true)
            ->whereNull('archived_at')
            ->where('starts_on', '<=', $today)
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->with('logs')
            ->chunkById(100, function ($habits) use ($user, $pushSender, $today, $weekday) {
                foreach ($habits as $habit) {
                    if ($habit->frequency->value === 'weekdays'
                        && ! in_array($weekday, array_map('intval', $habit->weekdays ?? []), true)) {
                        continue;
                    }
                    $done = $habit->logs->contains(fn ($log) => $log->log_date->toDateString() === $today && $log->status->value === 'done');
                    if ($done) {
                        continue;
                    }
                    $time = $habit->frequency->value === 'weekdays'
                        ? (data_get($habit->schedule_times, (string) $weekday) ?: $habit->preferred_time)
                        : $habit->preferred_time;
                    if (! $time) {
                        continue;
                    }
                    $scheduled = Carbon::createFromFormat('Y-m-d H:i', $today.' '.$time, $user->timezone);
                    $occurrence = 'habit-'.$habit->id.'-'.$today;
                    $this->deliver(
                        $user,
                        $pushSender,
                        'habit',
                        $habit->id,
                        $occurrence,
                        $scheduled,
                        'Saatnya kebiasaan',
                        $habit->title,
                        '/dashboard/habits'
                    );
                }
            });
    }

    private function sendObligationReminders(User $user, WebPushSender $pushSender): void
    {
        $today = Carbon::now($user->timezone)->startOfDay();

        Obligation::query()
            ->where('user_id', $user->id)
            ->where('reminder_enabled', true)
            ->whereNull('archived_at')
            ->with('payments')
            ->chunkById(100, function ($obligations) use ($user, $pushSender, $today) {
                foreach ($obligations as $obligation) {
                    for ($monthOffset = -1; $monthOffset <= 1; $monthOffset++) {
                        $month = $today->copy()->addMonthsNoOverflow($monthOffset)->startOfMonth();
                        $due = $month->copy()->day(min((int) $obligation->due_day, $month->daysInMonth));
                        if ($due->toDateString() < $obligation->starts_on->toDateString()) {
                            continue;
                        }
                        $scheduled = $due->copy()
                            ->subDays((int) $obligation->remind_days_before)
                            ->setTimeFromTimeString($obligation->reminder_time ?: '07:00');
                        $occurrence = 'obligation-'.$obligation->id.'-'.$due->toDateString();
                        $paid = $obligation->payments->contains(
                            fn ($payment) => $payment->due_on->toDateString() === $due->toDateString()
                        );
                        if ($paid) {
                            continue;
                        }
                        $this->deliver(
                            $user,
                            $pushSender,
                            'obligation',
                            $obligation->id,
                            $occurrence,
                            $scheduled,
                            'Tagihan mendekati jatuh tempo',
                            $obligation->title,
                            '/dashboard/obligations'
                        );
                    }
                }
            });
    }

    private function deliver(
        User $user,
        WebPushSender $pushSender,
        string $type,
        int $id,
        string $occurrence,
        Carbon $scheduled,
        string $title,
        string $body,
        string $url
    ): void {
        $now = Carbon::now();
        if ($scheduled->utc()->gt($now)) {
            return;
        }
        $delivery = ReminderDelivery::query()->firstOrCreate(
            [
                'remindable_type' => $type,
                'remindable_id' => $id,
                'occurrence_key' => $occurrence,
            ],
            [
                'user_id' => $user->id,
                'scheduled_at' => $scheduled->utc(),
            ]
        );
        abort_unless($delivery->user_id === $user->id, 404);
        if ($delivery->sent_at !== null) {
            return;
        }
        if ($delivery->snoozed_until !== null && $delivery->snoozed_until->gt($now)) {
            return;
        }
        $delivery->update(['sent_at' => $now, 'snoozed_until' => null]);
        try {
            $pushSender->send($user, [
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'snooze_url' => URL::temporarySignedRoute(
                    'user.reminders.snooze',
                    now()->addHours(2),
                    ['delivery' => $delivery->id, 'minutes' => 15]
                ),
            ]);
        } catch (Throwable $exception) {
            $delivery->update(['sent_at' => null]);
            Log::warning('Pengingat terjadwal gagal dikirim.', [
                'user_id' => $user->id,
                'remindable_type' => $type,
                'remindable_id' => $id,
                'exception' => $exception::class,
            ]);
        }
    }
}
