<?php

namespace Tests\Feature\Profile;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_shares_user_roles_active_role_and_flash(): void
    {
        $user = User::factory()->withRole(RoleName::Household, RoleName::Buyer)->create();

        $this->actingAs($user)->get('/profile')->assertInertia(fn ($page) => $page
            ->component('Profile/Edit')
            ->where('auth.user.id', $user->id)
            ->missing('auth.user.password')
            ->missing('auth.user.phone')
            ->has('auth.roles', 2)
            ->where('auth.active_role.value', 'household')
            ->where('auth.active_role.dashboard', 'household.collections.index')
            ->has('flash')
            ->has('availableRoles', 3));
    }

    public function test_dashboard_redirects_to_the_active_role(): void
    {
        $user = User::factory()->withRole(RoleName::Recycler, RoleName::Artisan)->create();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('recycler.dashboard'));

        $user->switchRole(RoleName::Artisan);
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('artisan.dashboard'));
    }

    public function test_user_without_roles_sees_the_choose_a_role_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Dashboard')->where('activeRole', null));
    }

    public function test_switching_to_a_held_role_changes_the_dashboard(): void
    {
        $user = User::factory()->withRole(RoleName::Household, RoleName::Buyer)->create();

        $this->actingAs($user)->post('/roles/switch', ['role' => 'buyer'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(RoleName::Buyer, $user->fresh()->activeRole());
    }

    public function test_switching_to_a_role_you_do_not_hold_is_rejected(): void
    {
        $user = User::factory()->withRole(RoleName::Household)->create();

        $this->actingAs($user)->post('/roles/switch', ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->assertSame(RoleName::Household, $user->fresh()->activeRole());
    }

    public function test_user_can_add_an_everyday_role_but_not_admin(): void
    {
        $user = User::factory()->withRole(RoleName::Household)->create();

        $this->actingAs($user)->post('/profile/roles', ['role' => 'buyer'])->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasRole('buyer'));

        $this->actingAs($user)->post('/profile/roles', ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->actingAs($user)->post('/profile/roles', ['role' => 'buyer'])->assertSessionHasErrors('role');
        $this->assertFalse($user->fresh()->hasRole('admin'));
    }

    public function test_profile_update_saves_phone_in_momo_format(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'Kofi', 'email' => $user->email, 'phone' => '+233 20 123 4567'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('233201234567', $user->fresh()->phone);

        $this->actingAs($user)->get('/profile')->assertInertia(fn ($page) => $page->where('profile.phone', '020 123 4567'));
    }

    public function test_landing_page_renders_for_guests(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Welcome')->has('roles', 5));
    }
}
