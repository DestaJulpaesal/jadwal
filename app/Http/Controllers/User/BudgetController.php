<?php

namespace App\Http\Controllers\User;

use App\Enums\MoneyCategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveBudgetRequest;
use App\Models\Budget;
use App\Support\Feedback;
use App\Support\MonthRange;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function store(SaveBudgetRequest $request)
    {
        $data = $request->validated();
        $budget = $request->user()->budgets()
            ->withTrashed()
            ->where('money_category_id', $data['money_category_id'])
            ->where('month', $data['month'])
            ->first();

        if ($budget?->trashed()) {
            $budget->update(['amount' => $data['amount']]);
            $budget->restore();
        } elseif (! $budget) {
            $request->user()->budgets()->create($data);
        }

        return Feedback::success(back(), __('ui.feedback.budget_saved'));
    }

    public function update(SaveBudgetRequest $request, Budget $budget)
    {
        $this->authorize('update', $budget);
        abort_if($budget->user_id !== $request->user()->id, 404);
        $budget->update($request->validated());

        return Feedback::success(back(), __('ui.feedback.budget_saved'));
    }

    public function destroy(Request $request, Budget $budget)
    {
        $this->authorize('delete', $budget);
        abort_if($budget->user_id !== $request->user()->id, 404);
        $budget->delete();

        return Feedback::success(back(), __('ui.feedback.budget_deleted'), [
            'label' => 'Urungkan',
            'url' => route('user.budgets.restore', $budget->id),
            'method' => 'POST',
        ]);
    }

    public function restore(Request $request, int $budgetId)
    {
        $budget = $request->user()->budgets()->withTrashed()->findOrFail($budgetId);
        $this->authorize('update', $budget);
        abort_unless($budget->trashed(), 404);
        $budget->restore();

        return Feedback::success(back(), __('ui.feedback.budget_restored'));
    }

    public function copyPrevious(Request $request)
    {
        $this->authorize('create', Budget::class);
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        $range = MonthRange::fromString($month);
        $sourceBudgets = $request->user()->budgets()
            ->where('month', $range->previous()->key())
            ->whereHas('moneyCategory', fn ($query) => $query
                ->where('type', MoneyCategoryType::Expense->value)
                ->whereNull('archived_at'))
            ->get();

        $now = now();
        $rows = $sourceBudgets->map(fn (Budget $budget) => [
            'user_id' => $request->user()->id,
            'money_category_id' => $budget->money_category_id,
            'month' => $month,
            'amount' => $budget->amount,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($rows !== []) {
            Budget::query()->insertOrIgnore($rows);
        }

        return Feedback::success(back(), __('ui.feedback.budget_copied'));
    }
}
