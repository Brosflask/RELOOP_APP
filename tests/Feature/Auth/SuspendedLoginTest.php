<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuspendedLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_users_cannot_log_in(): void
    {
        $user = User::factory()->withRole(RoleName::Buyer)->suspended()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
