<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_opens_login_for_guests(): void
    {
        $response = $this->get(route('home'));

        $response->assertRedirect(route('login'));

        $this->get(route('login'))->assertOk()
            ->assertSee('Alamat email')
            ->assertDontSee('Sign in with a passkey')
            ->assertDontSee('Or continue with email');
    }

    public function test_home_opens_dashboard_for_authenticated_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertRedirect(route('dashboard'));
    }
}
