<?php

namespace App\Console\Commands;

use App\Mail\WeeklySummaryMail;
use App\Models\User;
use App\Services\WeeklySummary;
use App\Services\WebPushSender;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWeeklySummary extends Command
{
    protected $signature = 'app:send-weekly-summary';

    protected $description = 'Kirim ringkasan mingguan melalui email dan push';

    public function handle(WeeklySummary $weeklySummary, WebPushSender $pushSender): int
    {
        User::query()
            ->where('is_active', true)
            ->where('weekly_summary_enabled', true)
            ->chunkById(100, function ($users) use ($weeklySummary, $pushSender) {
                foreach ($users as $user) {
                    $localNow = Carbon::now($user->timezone);
                    $today = $localNow->toDateString();
                    if (
                        $localNow->dayOfWeekIso !== (int) $user->weekly_summary_day
                        || $localNow->format('H:i') < ($user->weekly_summary_time ?: '09:00')
                        || $user->weekly_summary_last_sent_on?->toDateString() === $today
                    ) {
                        continue;
                    }

                    $summary = $weeklySummary->forUser($user, $localNow);
                    $sendPush = $user->push_enabled
                        && $user->pushSubscriptions()->exists();
                    $delivered = false;

                    try {
                        Mail::to($user->email)->send(new WeeklySummaryMail(
                            $user->name,
                            $summary,
                            (bool) $user->hide_financial_amounts
                        ));
                        $delivered = true;
                    } catch (Throwable $exception) {
                        Log::warning('Ringkasan mingguan email gagal dikirim.', [
                            'user_id' => $user->id,
                            'exception' => $exception::class,
                        ]);
                        $this->error('Ringkasan mingguan email gagal dikirim.');
                    }

                    if ($sendPush) {
                        try {
                            $pushSender->send($user, [
                                'title' => 'Ringkasan mingguanmu sudah siap',
                                'body' => "{$summary['completed_tasks']} tugas selesai · {$summary['habit_done']} kebiasaan tercatat",
                                'url' => '/dashboard',
                            ]);
                            $delivered = true;
                        } catch (Throwable $exception) {
                            Log::warning('Ringkasan mingguan push gagal dikirim.', [
                                'user_id' => $user->id,
                                'exception' => $exception::class,
                            ]);
                            $this->error('Ringkasan mingguan push gagal dikirim.');
                        }
                    }
                    if ($delivered) {
                        $user->forceFill(['weekly_summary_last_sent_on' => $today])->save();
                    }
                }
            });

        return self::SUCCESS;
    }
}
