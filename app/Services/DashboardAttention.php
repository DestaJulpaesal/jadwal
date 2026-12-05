<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Support\MonthRange;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * @phpstan-type AttentionItem array{type:string,title:string,time:?string,status:string,url:string,quick_action:?string}
 */
class DashboardAttention
{
    public function __construct(
        private readonly AgendaService $agenda,
        private readonly BudgetProgress $budgetProgress
    ) {}

    /**
     * @return array{
     *     overdueTasks: Collection<int, Task>,
     *     attentionItems: Collection<int, AttentionItem>,
     *     count: int
     * }
     */
    public function forUser(
        User $user,
        CarbonInterface|string $today,
        bool $includeBudgetAttention = true,
        bool $includeAgendaAttention = true
    ): array {
        $today = Carbon::parse($today, $user->timezone)->toDateString();
        $cacheKey = implode(':', [
            self::class,
            $user->getKey(),
            $today,
            $includeBudgetAttention ? 'with-budget' : 'without-budget',
            $includeAgendaAttention ? 'with-agenda' : 'without-agenda',
        ]);
        $request = request();

        $cached = $request->attributes->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $nowUtc = Carbon::now('UTC');
        $overdueTasks = $user->tasks()
            ->with(['category', 'status'])
            ->whereDoesntHave('status', fn ($query) => $query->where('is_completed', true))
            ->where(function ($query) use ($nowUtc) {
                $query->where(function ($query) use ($nowUtc) {
                    $query->whereNotNull('due_date')->where('due_date', '<', $nowUtc);
                })->orWhere(function ($query) use ($nowUtc) {
                    $query->whereNull('due_date')
                        ->whereNotNull('ends_at')
                        ->where('ends_at', '<', $nowUtc);
                });
            })
            ->get()
            ->sortBy(fn (Task $task) => ($task->due_date ?? $task->ends_at)->timestamp)
            ->values();

        $attentionItems = $includeAgendaAttention
            ? $this->agenda->attentionFor($user, $today)
            : collect();
        if ($includeBudgetAttention && $includeAgendaAttention) {
            $monthRange = MonthRange::fromString(substr($today, 0, 7));

            foreach ($this->budgetProgress->forMonth($user, $monthRange) as $budgetItem) {
                if (! in_array($budgetItem['status'], ['warning', 'over'], true)
                    || $budgetItem['category'] === null
                    || $budgetItem['category']->archived_at !== null) {
                    continue;
                }

                $attentionItems->push([
                    'type' => 'budget_attention',
                    'title' => 'Anggaran: '.$budgetItem['category']->name,
                    'time' => null,
                    'status' => __('ui.budget.attention_'.$budgetItem['status']),
                    'url' => route('user.reports.index', ['month' => $monthRange->key()]),
                    'quick_action' => null,
                ]);
            }
        }

        $result = [
            'overdueTasks' => $overdueTasks,
            'attentionItems' => $attentionItems->values(),
            'count' => $overdueTasks->count() + $attentionItems->count(),
        ];
        $request->attributes->set($cacheKey, $result);

        return $result;
    }
}
