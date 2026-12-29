<?php

namespace App\Http\Controllers;

use App\Budget\MonthSpending;
use App\Loans\LoanReport;
use App\Models\Loan;
use App\Models\Team;
use App\Support\BudgetMonth;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The budget for someone who follows it without running it: what was planned
 * for each category, what was spent and what is left, then every expense.
 */
class SimpleViewController extends Controller
{
    public function overview(Team $current_team, MonthSpending $spending, ?string $month = null): Response
    {
        $month = $month === null ? CarbonImmutable::now()->startOfMonth() : BudgetMonth::fromUrl($month);
        $today = CarbonImmutable::today();

        return Inertia::render('simple/overview', [
            'month' => BudgetMonth::toUrl($month),
            'previousMonth' => BudgetMonth::toUrl($month->subMonth()),
            'nextMonth' => BudgetMonth::toUrl($month->addMonth()),
            ...$spending->overview($current_team, $month),
            'spentPerDay' => $spending->perDay($month),
            'loans' => Loan::query()->with(['parts', 'account', 'category'])->orderBy('name')->get()
                ->map(fn (Loan $loan) => LoanReport::summary($loan, $today))
                ->all(),
        ]);
    }

    public function spending(Team $current_team, MonthSpending $spending, ?string $month = null): Response
    {
        $month = $month === null ? CarbonImmutable::now()->startOfMonth() : BudgetMonth::fromUrl($month);

        return Inertia::render('simple/spending', [
            'month' => BudgetMonth::toUrl($month),
            'previousMonth' => BudgetMonth::toUrl($month->subMonth()),
            'nextMonth' => BudgetMonth::toUrl($month->addMonth()),
            'transactions' => $spending->transactions($month),
        ]);
    }
}
