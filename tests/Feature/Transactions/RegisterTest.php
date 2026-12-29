<?php

namespace Tests\Feature\Transactions;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Payee;
use App\Models\Team;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionRegister;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    private Account $checking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->team = $this->user->currentTeam;
        $this->checking = Account::factory()->for($this->team)->create(['name' => 'Boursorama']);
        $this->actingAs($this->user);
    }

    public function test_an_account_page_lists_its_transactions_with_its_balances()
    {
        $courses = Category::factory()->for($this->team)->create(['name' => 'Courses']);
        $leclerc = Payee::factory()->for($this->team)->create(['name' => 'Leclerc']);
        Transaction::factory()->for($this->team)->for($this->checking)->approved()->create(['amount' => 100_000, 'cleared' => true, 'date' => '2026-10-01', 'inflow_to_rta' => true]);
        Transaction::factory()->for($this->team)->for($this->checking)->approved()->create(['amount' => -18_09, 'cleared' => false, 'date' => '2026-10-22', 'payee_id' => $leclerc->id, 'category_id' => $courses->id]);
        Transaction::factory()->for($this->team)->create(['amount' => -5_000]);

        $this->get(route('accounts.show', ['current_team' => $this->team, 'account' => $this->checking]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('accounts/show')
                ->where('register.balances', ['cleared' => 100_000, 'uncleared' => -18_09, 'working' => 100_000 - 18_09])
                ->has('register.transactions', 2)
                ->where('register.transactions.0.payee.name', 'Leclerc')
                ->where('register.transactions.0.category.name', 'Courses')
                ->where('register.transactions.0.amount', -18_09)
                ->where('register.transactions.1.inflowToRta', true)
                ->has('pickers.payees')
                ->has('pickers.categoryGroups')
                ->has('pickers.accounts'));
    }

    public function test_the_inbox_filter_keeps_unapproved_or_uncategorized_transactions()
    {
        $courses = Category::factory()->for($this->team)->create();
        $savings = Account::factory()->for($this->team)->create(['type' => AccountType::Savings]);

        Transaction::factory()->for($this->team)->for($this->checking)->approved()->create(['category_id' => $courses->id, 'memo' => 'done']);
        Transaction::factory()->for($this->team)->for($this->checking)->create(['category_id' => $courses->id, 'approved_at' => null, 'memo' => 'to approve']);
        Transaction::factory()->for($this->team)->for($this->checking)->approved()->create(['category_id' => null, 'memo' => 'needs category']);
        Transaction::createTransfer($this->checking, $savings, 1_000, now(), $this->user);
        Transaction::query()->update(['approved_at' => now()]);
        Transaction::where('memo', 'to approve')->update(['approved_at' => null]);

        $this->get(route('accounts.show', ['current_team' => $this->team, 'account' => $this->checking, 'filter' => 'inbox']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('register.filter', 'inbox')
                ->has('register.transactions', 2)
                ->where('register.transactions', fn ($transactions) => collect($transactions)->pluck('memo')->sort()->values()->all() === ['needs category', 'to approve'])
                ->where('inboxCount', 2));
    }

    public function test_all_accounts_lists_every_transaction_with_its_account()
    {
        $savings = Account::factory()->for($this->team)->create(['name' => 'Livret A', 'type' => AccountType::Savings]);
        Transaction::factory()->for($this->team)->for($this->checking)->create();
        Transaction::factory()->for($this->team)->for($savings)->create();

        $this->get(route('accounts.index', ['current_team' => $this->team]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('accounts/index')
                ->has('register.transactions', 2)
                ->has('register.transactions.0.account.name'));
    }

    public function test_the_register_comes_page_by_page_newest_first()
    {
        foreach (range(1, TransactionRegister::PER_PAGE + 3) as $n) {
            Transaction::factory()->for($this->team)->for($this->checking)->create(['date' => '2026-10-01', 'memo' => "n°{$n}"]);
        }
        $url = route('accounts.index', ['current_team' => $this->team]);

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('register.transactions', TransactionRegister::PER_PAGE)
            ->where('register.transactions.0.memo', 'n°103')
            ->where('register.page', ['current' => 1, 'last' => 2, 'from' => 1, 'to' => 100, 'total' => 103]));

        $this->get($url.'?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('register.transactions', 3)
            ->where('register.transactions.2.memo', 'n°1')
            ->where('register.page.from', 101));

        // Past the end (its lines were just approved or deleted): the last page, not an empty one.
        $this->get($url.'?page=9')->assertInertia(fn (Assert $page) => $page
            ->has('register.transactions', 3)
            ->where('register.page.current', 2));
    }

    public function test_the_search_looks_at_the_payee_the_category_the_memo_the_bank_label_and_the_amount()
    {
        $courses = Category::factory()->for($this->team)->create(['name' => 'Courses']);
        $leclerc = Payee::factory()->for($this->team)->create(['name' => 'Leclerc']);
        $make = fn (array $attributes) => Transaction::factory()->for($this->team)->for($this->checking)->create($attributes);

        $make(['memo' => 'payee', 'amount' => -10_00, 'payee_id' => $leclerc->id]);
        $make(['memo' => 'category', 'amount' => -20_00, 'category_id' => $courses->id]);
        $make(['memo' => 'label', 'amount' => -30_00, 'raw_label' => 'CARTE 22/10/26 BONNEAU BOULANG']);
        $make(['memo' => 'amount', 'amount' => -1_234_50]);
        $make(['memo' => 'refund', 'amount' => 1_234_50]);
        $split = $make(['memo' => 'split', 'amount' => -40_00]);
        $split->splits()->create(['category_id' => $courses->id, 'amount' => -40_00, 'memo' => 'Cartouches']);

        $found = fn (string $search): array => collect(
            $this->get(route('accounts.index', ['current_team' => $this->team, 'q' => $search]))->assertOk()->inertiaProps('register.transactions'),
        )->pluck('memo')->sort()->values()->all();

        $this->assertSame(['payee'], $found('lecl'));
        $this->assertSame(['category', 'split'], $found('courses'));
        $this->assertSame(['label'], $found(' bonneau '));
        $this->assertSame(['split'], $found('cartouches'));
        $this->assertSame(['amount', 'refund'], $found('1 234,50'));
        $this->assertSame(['amount', 'refund'], $found('-1234.5'));
        $this->assertSame([], $found('introuvable'));
        $this->assertCount(6, $found(''));
    }

    public function test_the_search_stays_in_its_account_and_in_the_inbox()
    {
        $savings = Account::factory()->for($this->team)->create(['type' => AccountType::Savings]);
        Transaction::factory()->for($this->team)->for($this->checking)->approved()->inflowToReadyToAssign(10_00)->create(['memo' => 'prime approuvée']);
        Transaction::factory()->for($this->team)->for($this->checking)->create(['memo' => 'prime à valider']);
        Transaction::factory()->for($this->team)->for($savings)->create(['memo' => 'prime ailleurs']);
        Transaction::factory()->create(['memo' => 'prime d’un autre foyer']);

        $this->get(route('accounts.show', ['current_team' => $this->team, 'account' => $this->checking, 'q' => 'prime']))
            ->assertInertia(fn (Assert $page) => $page->has('register.transactions', 2)->where('register.page.total', 2));
        $this->get(route('accounts.show', ['current_team' => $this->team, 'account' => $this->checking, 'q' => 'prime', 'filter' => 'inbox']))
            ->assertInertia(fn (Assert $page) => $page->has('register.transactions', 1)->where('register.transactions.0.memo', 'prime à valider'));
    }
}
