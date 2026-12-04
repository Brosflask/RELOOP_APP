<?php

namespace Database\Factories;

use App\Enums\StoryBackground;
use App\Enums\StoryFont;
use App\Enums\StoryKind;
use App\Models\Story;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Story> */
class StoryFactory extends Factory
{
    protected $model = Story::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => StoryKind::Text,
            'body' => $this->faker->sentence(8),
            'background' => StoryBackground::Charcoal,
            'font' => StoryFont::Clean,
            'expires_at' => now()->addHours(Story::LIFETIME_HOURS),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subHour()]);
    }
}
