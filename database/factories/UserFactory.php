<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 *
 * User::factory()->create()                      a user with no roles
 * User::factory()->withRole(RoleName::Buyer)->create()
 * User::factory()->create()->assignRole('buyer')  same thing, chainable
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '23324'.fake()->unique()->numerify('#######'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function withRole(RoleName|string ...$roles): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(...$roles));
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function suspended(): static
    {
        return $this->afterCreating(fn (User $user) => $user->suspend());
    }
}
