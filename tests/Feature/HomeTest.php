<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page()
    {
        User::factory()->create();

        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_members_are_sent_to_their_dashboard()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('dashboard', ['current_team' => $user->currentTeam->slug]));
    }

    public function test_the_tab_title_uses_the_name_of_the_app()
    {
        config(['app.name' => 'Casa']);

        // The title of the first answer, then the prop the front end builds the others with.
        $this->get(route('register'))
            ->assertSee('>Casa</title>', false)
            ->assertInertia(fn (Assert $page) => $page->where('name', 'Casa'));
    }
}
