<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ama Mensah',
            'email' => 'Ama@Example.com',
            'phone' => '024 123 4567',
            'roles' => ['household', 'buyer'],
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_registration_screen_lists_roles_without_admin(): void
    {
        $this->get('/register')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Auth/Register')
            ->has('roles', 5)
            ->where('roles.0.value', 'household'));
    }

    public function test_new_user_gets_the_chosen_roles_and_lands_on_the_dashboard(): void
    {
        $response = $this->post('/register', $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'ama@example.com')->firstOrFail();
        $this->assertSame('233241234567', $user->phone);
        $this->assertEqualsCanonicalizing(['household', 'buyer'], $user->roleNames());
        $this->assertSame(RoleName::Household, $user->activeRole());
    }

    public function test_admin_cannot_be_chosen_at_sign_up(): void
    {
        $this->post('/register', $this->payload(['roles' => ['buyer', 'admin']]))
            ->assertSessionHasErrors('roles.1');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ama@example.com']);
    }

    public function test_at_least_one_role_is_required(): void
    {
        $this->post('/register', $this->payload(['roles' => []]))->assertSessionHasErrors('roles');
        $this->assertGuest();
    }

    public function test_phone_must_be_a_ghana_mobile_number_and_unique(): void
    {
        $this->post('/register', $this->payload(['phone' => '12345']))->assertSessionHasErrors('phone');

        User::factory()->create(['phone' => '0241234567']);
        $this->post('/register', $this->payload())->assertSessionHasErrors('phone');
    }

    public function test_phone_is_optional(): void
    {
        $this->post('/register', $this->payload(['phone' => '']))->assertSessionHasNoErrors();
        $this->assertNull(User::where('email', 'ama@example.com')->value('phone'));
    }
}
