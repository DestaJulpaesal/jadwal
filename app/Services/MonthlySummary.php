<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\User;
use App\Support\MonthRange;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthlySummary
{
    public function forMonth(User $user, string $month): array
    {
        $start = \Illuminate\Support\Carbon::parse($month)->startOfMonth()->toDateString();
        $end = \Illuminate\Support\Carbon::parse($month)->endOfMonth()->toDateString();
        $totals = DB::table('transactions')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->whereBetween('occurred_on', [$start, $end])
            ->where(function ($query) {
                $query->whereNull('source_type')
                    ->orWhereNotIn('source_type', ['loan', 'loan_repayment', 'adjustment']);
            })
            ->selectRaw(
                'SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS income,
                SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS expense',
                [TransactionType::Income->value, TransactionType::Expense->value]
            )
            ->first();
        $income = (int) ($totals->income ?? 0);
        $expense = (int) ($totals->expense ?? 0);

        return ['income' => $income, 'expense' => $expense, 'net' => $income - $expense];
    }

    /**
     * @return Collection<int, array{month:string,label:string,income:int,expense:int}>
     */
    public function trend(User $user, MonthRange $endingMonth): Collection
    {
        $firstMonth = $endingMonth->start->subMonthsNoOverflow(5)->startOfMonth();
        $months = collect();

        for ($month = $firstMonth; $month->lte($endingMonth->start); $month = $month->addMonth()) {
            $range = MonthRange::fromString($month->format('Y-m'));
            $totals = DB::table('transactions')
                ->where('user_id', $user->id)
                ->whereNull('deleted_at')
                ->whereBetween('occurred_on', [
                    $range->start->toDateString(),
                    $range->end->toDateString(),
                ])
                ->where(function ($query) {
                    $query->whereNull('source_type')
                        ->orWhereNotIn('source_type', ['loan', 'loan_repayment', 'adjustment']);
                })
                ->selectRaw(
                    'SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS income,
                    SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS expense',
                    [TransactionType::Income->value, TransactionType::Expense->value]
                )
                ->first();

            $months->push([
                'month' => $range->key(),
                'label' => $range->start->translatedFormat('M'),
                'income' => (int) ($totals->income ?? 0),
                'expense' => (int) ($totals->expense ?? 0),
            ]);
        }

        return $months;
    }
}
