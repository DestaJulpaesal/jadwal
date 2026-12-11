<?php

namespace App\Console\Commands;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateRecurringTransactions extends Command
{
    protected $signature = 'app:generate-recurring-transactions';

    protected $description = 'Generate transactions that are due from recurring templates';

    public function handle(): int
    {
        User::query()
            ->where('is_active', true)
            ->chunkById(100, function ($users) {
                foreach ($users as $user) {
                    $today = Carbon::now($user->timezone)->startOfDay();
                    RecurringTransaction::query()
                        ->where('user_id', $user->id)
                        ->whereNull('archived_at')
                        ->whereDate('next_occurrence', '<=', $today->toDateString())
                        ->with(['wallet', 'destinationWallet', 'moneyCategory'])
                        ->orderBy('next_occurrence')
                        ->chunkById(100, function ($recurringTransactions) use ($user, $today) {
                            foreach ($recurringTransactions as $recurring) {
                                $this->generateDue($user, $recurring, $today);
                            }
                        });
                }
            });

        return self::SUCCESS;
    }

    private function generateDue(User $user, RecurringTransaction $recurring, Carbon $today): void
    {
        $next = $recurring->next_occurrence->copy()->startOfDay();

        while ($next->lte($today)) {
            if ($recurring->ends_on && $next->gt($recurring->ends_on)) {
                $recurring->update(['archived_at' => now()]);
                break;
            }

            try {
                DB::transaction(function () use ($user, $recurring, $next) {
                    $locked = RecurringTransaction::query()
                        ->whereKey($recurring->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    if ($locked->archived_at || $locked->next_occurrence->toDateString() !== $next->toDateString()) {
                        return;
                    }

                    $existing = Transaction::withTrashed()
                        ->where('user_id', $user->id)
                        ->where('source_type', 'recurring')
                        ->where('source_id', $locked->id)
                        ->where('occurred_on', $next->toDateString())
                        ->exists();
                    if (! $existing) {
                        $user->transactions()->create([
                            'wallet_id' => $locked->wallet_id,
                            'to_wallet_id' => $locked->to_wallet_id,
                            'type' => $locked->type,
                            'amount' => $locked->amount,
                            'money_category_id' => $locked->money_category_id,
                            'occurred_on' => $next->toDateString(),
                            'note' => $locked->note ?: $locked->title,
                            'source_type' => 'recurring',
                            'source_id' => $locked->id,
                        ]);
                    }

                    $locked->update([
                        'last_generated_on' => $next->toDateString(),
                        'next_occurrence' => $this->advance($next, $locked->frequency, (int) $locked->interval)->toDateString(),
                    ]);
                });
            } catch (Throwable $exception) {
                Log::warning('Transaksi berulang gagal dibuat.', [
                    'user_id' => $user->id,
                    'recurring_transaction_id' => $recurring->id,
                    'occurrence' => $next->toDateString(),
                    'exception' => $exception::class,
                ]);
                break;
            }

            $recurring->refresh();
            $next = $recurring->next_occurrence->copy()->startOfDay();
        }
    }

    private function advance(Carbon $date, string $frequency, int $interval): Carbon
    {
        return match ($frequency) {
            'weekly' => $date->copy()->addWeeks($interval),
            'monthly' => $date->copy()->addMonthsNoOverflow($interval),
            default => $date->copy()->addDays($interval),
        };
    }
}
