<?php

namespace Database\Factories;

use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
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

    /**
     * Give roles and an admin-approved ID verification for each role that
     * needs one (collector, recycler, artisan), as if an admin checked them.
     */
    public function verifiedAs(RoleName|string ...$roles): static
    {
        return $this->afterCreating(function (User $user) use ($roles) {
            $user->assignRole(...$roles);

            foreach ($roles as $role) {
                $role = $role instanceof RoleName ? $role : RoleName::from($role);
                if (! $role->requiresVerification()) {
                    continue;
                }
                $user->verifications()->create([
                    'role' => $role,
                    'status' => VerificationStatus::Approved,
                    'id_type' => IdDocumentType::GhanaCard,
                    'id_number' => 'GHA-'.str_pad((string) $user->id, 9, '0', STR_PAD_LEFT).'-1',
                    'document_path' => "verifications/{$user->id}/test.pdf",
                    'document_name' => 'test.pdf',
                    'reviewed_at' => now(),
                ]);
            }
        });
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
