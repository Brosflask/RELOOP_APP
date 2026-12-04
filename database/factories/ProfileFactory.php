<?php

namespace Database\Factories;

use App\Enums\GhanaRegion;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Profile> */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'region' => GhanaRegion::GreaterAccra,
            'town' => fake()->randomElement(['Madina', 'Adenta', 'Kaneshie', 'Tema', 'Dansoman', 'Spintex']),
            'address' => fake()->streetAddress(),
            'gps_address' => 'GA-'.fake()->numerify('###-####'),
        ];
    }

    public function business(?string $name = null): static
    {
        return $this->state(fn () => [
            'business_name' => $name ?? fake()->company(),
            'business_registration_number' => 'CS'.fake()->numerify('#########'),
        ]);
    }
}
