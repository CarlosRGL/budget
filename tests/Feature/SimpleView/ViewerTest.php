<?php

namespace Tests\Feature\SimpleView;

use App\Actions\Accounts\CreateAccount;
use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Team;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ViewerTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $viewer;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-20 12:00'));
        $this->owner = User::factory()->create();
        $this->team = $this->owner->currentTeam;
        $this->viewer = User::factory()->create();
        $this->team->members()->attach($this->viewer->id, ['role' => 'viewer']);
        $this->viewer->forceFill(['current_team_id' => $this->team->id])->save();
    }

    public function test_a_viewer_lands_on_the_month_overview_instead_of_the_budget(): void
    {
        $this->actingAs($this->viewer);

        $this->get(route('budget.show', ['current_team' => $this->team]))->assertRedirect(route('simple.overview', ['current_team' => $this->team]));
        $this->get(route('accounts.index', ['current_team' => $this->team]))->assertRedirect(route('simple.overview', ['current_team' => $this->team]));
        $this->get(route('stats.show', ['current_team' => $this->team]))->assertOk();
        $this->get(route('loans.index', ['current_team' => $this->team]))->assertOk();
    }

    public function test_a_viewer_cannot_change_anything(): void
    {
        $category = Category::factory()->for($this->team)->create();
        $this->actingAs($this->viewer);

        $this->put(route('budget.assignment.update', [$this->team, '2026-10', $category]), ['amount' => 100_00])->assertForbidden();
        $this->post(route('loans.store', ['current_team' => $this->team]), [])->assertForbidden();
    }

    public function test_the_overview_shows_planned_spent_and_left_per_category(): void
    {
        $this->actingAs($this->owner);
        $category = Category::factory()->for($this->team)->create(['name' => 'Courses']);
        $account = app(CreateAccount::class)->handle($this->owner, 'Compte joint', AccountType::Checking, true, 1_000_00, CarbonImmutable::parse('2026-10-01'));
        $this->put(route('budget.assignment.update', [$this->team, '2026-10', $category]), ['amount' => 400_00]);
        Transaction::create(['account_id' => $account->id, 'date' => '2026-10-12', 'category_id' => $category->id, 'amount' => -150_00, 'cleared' => true]);

        $this->actingAs($this->viewer)
            ->get(route('simple.overview', ['current_team' => $this->team]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('simple/overview')
                ->where('groups.0.categories.0.name', 'Courses')
                ->where('groups.0.categories.0.planned', 400_00)
                ->where('groups.0.categories.0.spent', 150_00)
                ->where('groups.0.categories.0.left', 250_00)
                ->where('recent.0.amount', -150_00));

        $this->get(route('simple.spending', ['current_team' => $this->team]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('simple/spending')
                ->where('transactions.0.categories', ['Courses']));
    }

    public function test_the_overview_gives_the_spending_of_each_day(): void
    {
        $this->actingAs($this->owner);
        $groceries = Category::factory()->for($this->team)->create(['name' => 'Courses']);
        $hidden = Category::factory()->for($this->team)->create(['name' => 'Ancienne', 'hidden' => true]);
        $joint = app(CreateAccount::class)->handle($this->owner, 'Compte joint', AccountType::Checking, true, 1_000_00, CarbonImmutable::parse('2026-10-01'));
        $savings = app(CreateAccount::class)->handle($this->owner, 'Livret', AccountType::Savings, false, 0, CarbonImmutable::parse('2026-10-01'));
        $spend = fn (int $amount, string $date, ?Category $category, ?int $account = null) => Transaction::create([
            'account_id' => $account ?? $joint->id, 'date' => $date, 'category_id' => $category?->id, 'amount' => -$amount, 'cleared' => true,
        ]);

        $spend(40_00, '2026-10-12', $groceries);
        $spend(10_00, '2026-10-12', $groceries);
        // A refund lowers the spending of its day.
        $spend(-5_00, '2026-10-13', $groceries);
        // Only the lines of a split transaction carry a category.
        $spend(30_00, '2026-10-31', null)->splits()->createMany([
            ['category_id' => $groceries->id, 'amount' => -20_00],
            ['category_id' => $hidden->id, 'amount' => -10_00],
        ]);
        // Left out: another month, a hidden category, an account outside the budget, nothing categorized.
        $spend(99_00, '2026-09-30', $groceries);
        $spend(99_00, '2026-11-01', $groceries);
        $spend(99_00, '2026-10-14', $hidden);
        $spend(99_00, '2026-10-14', $groceries, $savings->id);
        $spend(99_00, '2026-10-14', null);

        $days = array_fill(0, 31, 0);
        $days[11] = 50_00;
        $days[12] = -5_00;
        $days[30] = 20_00;

        $this->actingAs($this->viewer)
            ->get(route('simple.overview', ['current_team' => $this->team, 'month' => '2026-10']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('spentPerDay', $days)
                ->where('groups.0.categories.0.spent', array_sum($days)));
    }

    public function test_the_spending_of_each_day_leaves_out_other_households(): void
    {
        $other = User::factory()->create();
        $category = Category::factory()->for($other->currentTeam)->create();
        $account = Account::factory()->for($other->currentTeam)->create(['on_budget' => true]);
        Transaction::factory()->for($other->currentTeam)->for($account)->create(['category_id' => $category->id, 'amount' => -80_00, 'date' => '2026-10-12']);

        $this->actingAs($this->viewer)
            ->get(route('simple.overview', ['current_team' => $this->team]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('spentPerDay', array_fill(0, 31, 0)));
    }

    public function test_other_members_keep_the_full_budget(): void
    {
        $this->actingAs($this->owner)->get(route('budget.show', ['current_team' => $this->team]))->assertOk();
    }
}
