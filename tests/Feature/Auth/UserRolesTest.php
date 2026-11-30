<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'role:buyer'])->get('/_test/buyer', fn () => 'buyer ok');
        Route::middleware(['web', 'auth', 'role:recycler,artisan'])->get('/_test/seller', fn () => 'seller ok');

        if (! Route::has('login')) {   // the real login route arrives with routes/auth.php
            Route::get('/login', fn () => 'login')->name('login');
            Route::getRoutes()->refreshNameLookups();
        }
    }

    public function test_role_seeder_creates_every_role_once(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->assertSame(count(RoleName::cases()), Role::count());
        $this->assertSame('Recycling company', Role::where('name', 'recycler')->value('label'));
    }

    public function test_a_user_can_hold_several_roles(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Household, RoleName::Buyer);

        $this->assertTrue($user->hasRole(RoleName::Household));
        $this->assertTrue($user->hasRole('buyer'));
        $this->assertFalse($user->hasRole(RoleName::Admin));
        $this->assertTrue($user->hasAnyRole([RoleName::Admin, 'buyer']));
        $this->assertEqualsCanonicalizing(['household', 'buyer'], $user->roleNames());
    }

    public function test_assigning_the_same_role_twice_keeps_one_row(): void
    {
        $user = User::factory()->withRole(RoleName::Buyer)->create();
        $user->assignRole('buyer');

        $this->assertSame(1, $user->roles()->count());
    }

    public function test_removing_a_role_also_clears_it_as_active(): void
    {
        $user = User::factory()->withRole(RoleName::Buyer, RoleName::Artisan)->create();
        $user->switchRole(RoleName::Artisan);

        $user->removeRole(RoleName::Artisan);

        $this->assertFalse($user->hasRole('artisan'));
        $this->assertNull($user->fresh()->active_role);
        $this->assertSame(RoleName::Buyer, $user->activeRole());
    }

    public function test_user_can_only_switch_to_a_role_they_hold(): void
    {
        $user = User::factory()->withRole(RoleName::Household, RoleName::Collector)->create();

        $user->switchRole('collector');
        $this->assertSame(RoleName::Collector, $user->fresh()->activeRole());

        $this->expectException(AuthorizationException::class);
        $user->switchRole(RoleName::Admin);
    }

    public function test_active_role_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->withRole(RoleName::Buyer)->create();
        $user->update(['active_role' => 'admin', 'suspended_at' => null]);

        $this->assertNull($user->fresh()->active_role);
    }

    public function test_role_middleware_allows_holders_and_blocks_others(): void
    {
        $buyer = User::factory()->withRole(RoleName::Buyer)->create();
        $household = User::factory()->withRole(RoleName::Household)->create();
        $artisan = User::factory()->withRole(RoleName::Artisan)->create();

        $this->actingAs($buyer)->get('/_test/buyer')->assertOk()->assertSee('buyer ok');
        $this->actingAs($household)->get('/_test/buyer')->assertForbidden();
        $this->actingAs($artisan)->get('/_test/seller')->assertOk();
        $this->actingAs($buyer)->get('/_test/seller')->assertForbidden();
    }

    public function test_switching_dashboard_never_grants_access(): void
    {
        $user = User::factory()->withRole(RoleName::Household)->create();
        $user->forceFill(['active_role' => RoleName::Buyer])->save();   // tampered value

        $this->assertSame(RoleName::Household, $user->fresh()->activeRole());
        $this->actingAs($user->fresh())->get('/_test/buyer')->assertForbidden();
    }

    public function test_suspended_users_are_blocked_even_with_the_role(): void
    {
        $user = User::factory()->withRole(RoleName::Buyer)->suspended()->create();

        // Signed out on the spot (SignOutSuspendedUsers) before the role check runs.
        $this->actingAs($user)->get('/_test/buyer')->assertRedirect('/login');
        $this->assertGuest();

        $user->reinstate();
        $this->actingAs($user->fresh())->get('/_test/buyer')->assertOk();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/_test/buyer')->assertRedirect('/login');
    }

    public function test_password_is_hashed_and_hidden(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->assertTrue(Hash::check('secret-pass-123', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_ghana_phone_numbers_are_stored_as_msisdn(): void
    {
        $this->assertSame('233241234567', User::factory()->create(['phone' => '024 123 4567'])->phone);
        $this->assertSame('233201234567', User::factory()->create(['phone' => '+233 20-123-4567'])->phone);
        $this->assertNull(User::factory()->create(['phone' => ''])->phone);
    }

    public function test_every_role_points_to_a_dashboard_and_admin_is_not_self_assignable(): void
    {
        foreach (RoleName::cases() as $role) {
            $this->assertNotEmpty($role->dashboardRoute());
        }

        $this->assertNotContains(RoleName::Admin, RoleName::selfAssignable());
    }
}
