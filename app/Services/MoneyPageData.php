<?php

namespace App\Services;

use App\Enums\LoanDirection;
use App\Enums\MoneyCategoryType;
use App\Enums\WalletType;
use App\Models\Obligation;
use App\Support\MonthRange;
use App\Support\UserClock;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MoneyPageData
{
    public function __construct(
        private WalletBalance $balances,
        private MonthlySummary $summary,
        private MonthlyCategoryReport $categoryReport,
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
            'section' => ['nullable', Rule::in(['overview', 'transactions', 'wallets', 'reports'])],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
        ]);
        $month = $filters['month'] ?? substr($today, 0, 7);
        $monthRange = MonthRange::fromString($month);
        $previousRange = $monthRange->previous();
        $section = $filters['section'] ?? 'overview';
        $status = $filters['status'] ?? 'active';
        $statusOptions = [
            'active' => __('ui.entity_status.active'),
            'archived' => __('ui.entity_status.archived'),
        ];
        $needsWalletData = in_array($section, ['transactions', 'wallets'], true);
        $wallets = $needsWalletData
            ? $this->balances->forUser($user, $section === 'wallets' && $status === 'archived')
            : collect();
        $negativeWallets = $section === 'wallets' && $status === 'archived'
            ? collect()
            : $wallets->filter(fn ($wallet) => $wallet->calculated_balance < 0)->values();
        $transactions = $section === 'transactions'
            ? $user->transactions()->with(['wallet', 'destinationWallet', 'moneyCategory'])
                ->whereBetween('occurred_on', [
                    $monthRange->start->toDateString(),
                    $monthRange->end->toDateString(),
                ])->orderByDesc('occurred_on')->orderByDesc('id')->paginate(15)->withQueryString()
            : collect();
        $categories = $needsWalletData
            ? $user->moneyCategories()
                ->when($section === 'wallets' && $status === 'archived',
                    fn ($query) => $query->whereNotNull('archived_at'),
                    fn ($query) => $query->whereNull('archived_at'))
                ->withCount(['transactions', 'obligations', 'budgets'])
                ->orderBy('type')->orderBy('name')->get()
            : collect();

        $previousMonth = $previousRange->key();
        $monthLabel = $monthRange->start->translatedFormat('F Y');
        $previousMonthLabel = $previousRange->start->translatedFormat('F');
        $needsSummary = in_array($section, ['overview', 'reports'], true);
        $totals = $needsSummary
            ? $this->summary->forMonth($user, $month)
            : ['income' => 0, 'expense' => 0, 'net' => 0];
        $previous = $section === 'reports'
            ? $this->summary->forMonth($user, $previousMonth)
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

        $reportCategories = $section === 'reports'
            ? $this->categoryReport->topExpenses($user, $monthRange)
            : collect();
        $largest = (int) $reportCategories->max('total');
        $comparison = $section !== 'reports' || $previous['expense'] === 0
            ? null
            : (int) round(($totals['expense'] - $previous['expense']) * 100 / $previous['expense']);
        $walletTypes = WalletType::cases();

        return compact(
            'wallets', 'negativeWallets', 'transactions', 'categories', 'totals',
            'month', 'monthLabel', 'today', 'walletTypes', 'previous',
            'previousMonth', 'previousMonthLabel', 'reportCategories', 'largest',
            'comparison', 'plannedObligations', 'plannedTotal', 'plannedLoans',
            'plannedLoanIncome', 'plannedLoanExpense', 'section', 'status',
            'statusOptions', 'budgetProgress', 'budgetCategories'
        );
    }
}
