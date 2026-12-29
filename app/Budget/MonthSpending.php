<?php

namespace App\Budget;

use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\Team;
use App\Models\Transaction;
use App\Models\TransactionSplit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The budget for someone who follows it without running it: what was planned
 * for each category, what was spent and what is left, then every expense.
 * The simple screens show these figures.
 */
class MonthSpending
{
    public function __construct(private BudgetCalculator $calculator) {}

    /**
     * The month at a glance: categories with what was planned, spent and left,
     * last month's spending to compare, and the latest transactions.
     *
     * @return array{groups: list<array<string, mixed>>, previousSpent: int, recent: list<array<string, mixed>>}
     */
    public function overview(Team $team, CarbonImmutable $month, int $recent = 5): array
    {
        return [
            'groups' => $this->groups($this->calculator->forMonth($team, $month)),
            'previousSpent' => $this->spent($this->calculator->forMonth($team, $month->subMonth())),
            'recent' => $this->transactions($month, $recent),
        ];
    }

    /**
     * The month's transactions on budget accounts, newest first, without the
     * transfers from one of the household's accounts to another.
     *
     * @return list<array<string, mixed>>
     */
    public function transactions(CarbonImmutable $month, ?int $limit = null): array
    {
        return array_values(Transaction::query()
            ->with(['payee:id,name', 'category:id,name', 'account:id,name', 'splits.category:id,name'])
            ->whereHas('account', fn (Builder $query) => $query->where('on_budget', true))
            ->where(fn (Builder $query) => $query->whereNull('transfer_pair_id')->orWhereNotNull('category_id'))
            ->whereBetween('date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->when($limit !== null, fn (Builder $query) => $query->limit((int) $limit))
            ->get()
            ->map($this->row(...))
            ->all());
    }

    /**
     * What was spent each day of the month in the visible categories, refunds
     * deducted: one amount per day, the 1st first. Same rule as the calculator,
     * so the days add up to the month's spending shown above them.
     *
     * @return list<int>
     */
    public function perDay(CarbonImmutable $month): array
    {
        $categories = Category::query()->where('hidden', false)->whereRelation('group', 'hidden', false)->pluck('id');
        $inMonthOnBudget = fn (Builder $query) => $query
            ->whereBetween('date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->whereHas('account', fn (Builder $account) => $account->where('on_budget', true));

        $days = array_fill(1, $month->daysInMonth, 0);

        foreach (Transaction::query()->whereIn('category_id', $categories)->where($inMonthOnBudget)->get(['id', 'date', 'amount']) as $transaction) {
            $days[$transaction->date->day] -= $transaction->amount;
        }

        $splits = TransactionSplit::query()
            ->whereIn('category_id', $categories)
            ->whereHas('transaction', $inMonthOnBudget)
            ->with('transaction:id,date')
            ->get();

        foreach ($splits as $split) {
            $days[$split->transaction->date->day] -= $split->amount;
        }

        return array_values($days);
    }

    /**
     * Spending of the month over every category, refunds deducted.
     */
    private function spent(MonthBudget $budget): int
    {
        return -array_sum(array_map(fn ($category) => $budget->category($category)->activity, Category::query()->pluck('id')->all()));
    }

    /**
     * The visible categories that have something this month, by group.
     *
     * @return list<array<string, mixed>>
     */
    private function groups(MonthBudget $budget): array
    {
        return array_values(CategoryGroup::with('categories')
            ->where('hidden', false)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(function (CategoryGroup $group) use ($budget) {
                $categories = $group->categories
                    ->reject(fn (Category $category) => $category->hidden)
                    ->map(function (Category $category) use ($budget) {
                        $month = $budget->category($category);

                        return [
                            'id' => $category->id,
                            'name' => $category->name,
                            // What the category had to spend this month: last
                            // month's leftover plus what was put in.
                            'planned' => $month->carryover + $month->assigned,
                            'spent' => -$month->activity,
                            'left' => $month->available,
                        ];
                    })
                    ->reject(fn (array $category) => $category['planned'] === 0 && $category['spent'] === 0 && $category['left'] === 0)
                    ->values()
                    ->all();

                return ['id' => $group->id, 'name' => $group->name, 'categories' => $categories];
            })
            ->filter(fn (array $group) => $group['categories'] !== [])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Transaction $transaction): array
    {
        $categories = $transaction->splits->isNotEmpty()
            ? $transaction->splits->map(fn ($split) => $split->category?->name)->filter()->unique()->values()->all()
            : ($transaction->category ? [$transaction->category->name] : []);

        return [
            'id' => $transaction->id,
            'date' => $transaction->date->toDateString(),
            'payee' => $transaction->payee?->name,
            'categories' => $categories,
            'income' => $transaction->inflow_to_rta,
            'account' => $transaction->account?->name,
            'memo' => $transaction->memo,
            'amount' => $transaction->amount,
        ];
    }
}
