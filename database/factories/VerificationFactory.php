<?php

namespace Database\Factories;

use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Verification>
 *
 * Verification::factory()->approved()->for($user)->create(['role' => RoleName::Recycler])
 * The user must also hold the role ($user->assignRole(...)) for isVerifiedFor() to be true.
 */
class VerificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => RoleName::Collector,
            'status' => VerificationStatus::Pending,
            'id_type' => IdDocumentType::GhanaCard,
            'id_number' => 'GHA-'.fake()->numerify('#########-#'),
            'document_path' => 'verifications/test/'.fake()->uuid().'.pdf',
            'document_name' => 'ghana-card.pdf',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => VerificationStatus::Approved, 'reviewed_at' => now()]);
    }

    public function rejected(string $reason = 'The photo is not readable.'): static
    {
        return $this->state(fn () => ['status' => VerificationStatus::Rejected, 'reviewed_at' => now(), 'review_note' => $reason]);
    }
}
