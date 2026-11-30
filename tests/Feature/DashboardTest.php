<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_operations_roles_land_on_their_scan_screen_and_have_bottom_navigation(): void
    {
        foreach (['permission_admin' => 'permits.create', 'guard' => 'permits.gate'] as $role => $route) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('dashboard'))->assertRedirect(route($route));
            $this->get(route($route))->assertOk()->assertSee('Navigasi utama');
            $this->get(route('profile.edit'))->assertOk()->assertSee('Keluar dari akun');
        }
    }
}
