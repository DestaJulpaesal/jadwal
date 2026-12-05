<?php

namespace App\Console\Commands;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Goal;
use App\Models\GoalUpdate;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\MoneyCategory;
use App\Models\Obligation;
use App\Models\ObligationPayment;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Console\Command;

class PurgeDeletedTasks extends Command
{
    protected $signature = 'tasks:purge-deleted';

    protected $description = 'Permanently remove user records that have been soft-deleted for more than 30 days.';

    public function handle(): int
    {
        $purged = 0;
        foreach ([
            HabitLog::class,
            GoalUpdate::class,
            ObligationPayment::class,
            LoanRepayment::class,
            Transaction::class,
            Budget::class,
            Task::class,
            Category::class,
            Habit::class,
            Goal::class,
            MoneyCategory::class,
            Obligation::class,
            Loan::class,
            Wallet::class,
        ] as $model) {
            $model::onlyTrashed()
                ->where('deleted_at', '<', now()->subDays(30))
                ->orderBy('id')
                ->chunkById(100, function ($records) use (&$purged): void {
                    foreach ($records as $record) {
                        $record->forceDelete();
                        $purged++;
                    }
                });
        }

        $this->info("{$purged} data terhapus permanen.");

        return self::SUCCESS;
    }
}
