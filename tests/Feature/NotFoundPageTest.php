<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_address_shows_the_page_with_a_link_home(): void
    {
        $this->get('/nulle/part', ['Accept-Language' => 'fr-FR,fr'])
            ->assertNotFound()
            ->assertSee('Page introuvable')
            ->assertSee('Revenir à l’accueil')
            ->assertSee('href="/"', false)
            ->assertSee('lang="fr"', false);
    }

    public function test_the_page_follows_the_language_of_the_member(): void
    {
        $member = User::factory()->create(['locale' => 'es']);

        $this->actingAs($member)
            ->get("/{$member->currentTeam->slug}/accounts/999", ['Accept-Language' => 'fr-FR,fr'])
            ->assertNotFound()
            ->assertSee('Página no encontrada');
    }

    public function test_the_page_follows_the_chosen_theme(): void
    {
        $this->get('/nulle/part')->assertSee('class="dark"', false);
        $this->withUnencryptedCookie('appearance', 'light')->get('/nulle/part')->assertSee('class="light"', false);
        $this->withUnencryptedCookie('appearance', 'system')->get('/nulle/part')->assertSee('class="system"', false);
        $this->withUnencryptedCookie('appearance', '"><script>')->get('/nulle/part')->assertSee('class="dark"', false);
    }

    public function test_someone_elses_household_looks_like_an_address_that_does_not_exist(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $account = Account::factory()->for($other->currentTeam)->create(['name' => 'Compte secret']);

        $this->actingAs($member)
            ->get("/{$member->currentTeam->slug}/accounts/{$account->id}")
            ->assertNotFound()
            ->assertDontSee('Compte secret')
            ->assertDontSee($other->currentTeam->name);
    }

    public function test_a_link_of_the_app_to_a_missing_page_opens_it_in_full(): void
    {
        // Unknown address: no middleware runs, so the answer is not Inertia's own version check.
        $this->get('/nulle/part?page=2', ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/nulle/part?page=2'));

        $this->get('/nulle/part', ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'budget/show'])->assertNotFound();
        $this->delete('/nulle/part', [], ['X-Inertia' => 'true'])->assertNotFound();
    }
}
