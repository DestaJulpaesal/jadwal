<?php

namespace App\Services;

use App\Enums\LoanDirection;
use App\Enums\MoneyCategoryType;
use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Models\Obligation;
use App\Support\Like;
use App\Support\MonthRange;
use App\Support\UserClock;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MoneyPageData
{
    public function __construct(
        private WalletBalance $balances,
        private MonthlySummary $summary,
        private ObligationSchedule $obligationSchedule,
        private LoanBalance $loanBalances,
        private BudgetProgress $budgetProgress,
        private UserClock $clock,
    ) {}

    public function forRequest(Request $request): array
    {
        $user = $request->user();
        $today = $this->clock->date($user);
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'section' => ['nullable', Rule::in(['overview', 'transactions', 'wallets', 'recurring'])],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
            'wallet_id' => ['nullable', 'integer', Rule::exists('wallets', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'category_id' => ['nullable', 'integer', Rule::exists('money_categories', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'type' => ['nullable', Rule::in(array_column(TransactionType::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $month = $filters['month'] ?? substr($today, 0, 7);
        $monthRange = MonthRange::fromString($month);
        $section = $filters['section'] ?? 'overview';
        $status = $filters['status'] ?? 'active';
        $statusOptions = [
            'active' => __('ui.entity_status.active'),
            'archived' => __('ui.entity_status.archived'),
        ];
        $needsWalletData = in_array($section, ['transactions', 'wallets', 'recurring'], true);
        $wallets = $needsWalletData
            ? $this->balances->forUser($user, $section === 'wallets' && $status === 'archived')
            : collect();
        $negativeWallets = $section === 'wallets' && $status === 'archived'
            ? collect()
            : $wallets->filter(fn ($wallet) => $wallet->calculated_balance < 0)->values();
        $dailyTotals = collect();
        $transactionFilterCount = collect(['wallet_id', 'category_id', 'type', 'search'])
            ->filter(fn ($key) => filled($filters[$key] ?? null))
            ->count();
        $transactions = collect();
        if ($section === 'transactions') {
            $transactionQuery = $user->transactions()
                ->whereBetween('occurred_on', [
                    $monthRange->start->toDateString(),
                    $monthRange->end->toDateString(),
                ]);
            if (! empty($filters['wallet_id'])) {
                $transactionQuery->where(fn ($query) => $query
                    ->where('wallet_id', $filters['wallet_id'])
                    ->orWhere('to_wallet_id', $filters['wallet_id']));
            }
            if (! empty($filters['category_id'])) {
                $transactionQuery->where('money_category_id', $filters['category_id']);
            }
            if (! empty($filters['type'])) {
                $transactionQuery->where('type', $filters['type']);
            }
            if (! empty($filters['search'])) {
                $pattern = '%'.Like::escape($filters['search']).'%';
                $transactionQuery->whereRaw("note LIKE ? ESCAPE '!'", [$pattern]);
            }

            $dailyTotals = (clone $transactionQuery)
                ->select('occurred_on')
                ->selectRaw(
                    'SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS income,
                    SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS expense,
                    SUM(CASE WHEN type = ? THEN amount ELSE 0 END) AS transfers',
                    [
                        TransactionType::Income->value,
                        TransactionType::Expense->value,
                        TransactionType::Transfer->value,
                    ]
                )
                ->groupBy('occurred_on')
                ->get()
                ->keyBy(fn ($totals) => \Illuminate\Support\Carbon::parse($totals->occurred_on)->toDateString());
            $transactions = (clone $transactionQuery)
                ->with(['wallet', 'destinationWallet', 'moneyCategory'])
                ->orderByDesc('occurred_on')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();
        }
        $categories = $needsWalletData
            ? $user->moneyCategories()
                ->when($section === 'wallets' && $status === 'archived',
                    fn ($query) => $query->whereNotNull('archived_at'),
                    fn ($query) => $query->whereNull('archived_at'))
                ->withCount(['transactions', 'obligations', 'budgets'])
                ->orderBy('type')->orderBy('name')->get()
            : collect();

        $monthLabel = $monthRange->start->translatedFormat('F Y');
        $needsSummary = $section === 'overview';
        $totals = $needsSummary
            ? $this->summary->forMonth($user, $month)
            : ['income' => 0, 'expense' => 0, 'net' => 0];

        $budgetProgress = collect();
        $budgetCategories = collect();
        if ($section === 'overview') {
            $budgetProgress = $this->budgetProgress->forMonth($user, $monthRange);
            $budgetCategories = $user->moneyCategories()
                ->where('type', MoneyCategoryType::Expense->value)
                ->whereNull('archived_at')
                ->orderBy('name')
                ->get();
        }

        $plannedObligations = collect();
        if ($section === 'overview') {
            $plannedObligations = $user->obligations()
                ->whereNull('archived_at')
                ->with(['payments', 'wallet', 'moneyCategory'])
                ->get()
                ->map(function (Obligation $obligation) use ($monthRange) {
                    $dueDate = $this->obligationSchedule->duePeriods(
                        $obligation,
                        $monthRange->start->toDateString(),
                        $monthRange->end->toDateString()
                    )[0] ?? null;
                    if ($dueDate === null) {
                        return null;
                    }
                    $obligation->setAttribute('planned_due_on', $dueDate);

                    return $obligation;
                })
                ->filter()
                ->sortBy('planned_due_on')
                ->values();
        }
        $plannedTotal = (int) $plannedObligations->sum('amount');

        $plannedLoans = collect();
        if ($section === 'overview') {
            $plannedLoans = $user->loans()
                ->whereNull('archived_at')
                ->whereNotNull('due_on')
                ->with('repayments')
                ->get()
                ->map(function ($loan) use ($monthRange, $today) {
                    $remaining = $this->loanBalances->remaining($loan);
                    $isOverdue = $monthRange->key() === substr($today, 0, 7)
                        && $loan->due_on->toDateString() < $today;
                    if ($remaining === 0 || (! $loan->due_on->isSameMonth($monthRange->start) && ! $isOverdue)) {
                        return null;
                    }
                    $loan->setAttribute('planned_amount', $remaining);
                    $loan->setAttribute('planned_status', $isOverdue ? 'overdue' : 'due');

                    return $loan;
                })
                ->filter()
                ->sortBy('due_on')
                ->values();
        }
        $plannedLoanIncome = (int) $plannedLoans
            ->where('direction', LoanDirection::Lent)
            ->sum('planned_amount');
        $plannedLoanExpense = (int) $plannedLoans
            ->where('direction', LoanDirection::Borrowed)
            ->sum('planned_amount');

        $walletTypes = WalletType::cases();
        $recurringTransactions = $section === 'recurring'
            ? $user->recurringTransactions()
                ->with(['wallet', 'destinationWallet', 'moneyCategory'])
                ->when(
                    $status === 'archived',
                    fn ($query) => $query->whereNotNull('archived_at'),
                    fn ($query) => $query->whereNull('archived_at')
                )
                ->orderBy('next_occurrence')
                ->orderBy('title')
                ->get()
            : collect();

        return compact(
            'wallets', 'negativeWallets', 'transactions', 'dailyTotals', 'transactionFilterCount', 'categories', 'totals',
            'month', 'monthLabel', 'today', 'walletTypes', 'filters',
            'plannedObligations', 'plannedTotal', 'plannedLoans',
            'plannedLoanIncome', 'plannedLoanExpense', 'section', 'status',
            'statusOptions', 'budgetProgress', 'budgetCategories', 'recurringTransactions'
        );
    }
}
