<?php

namespace Tests\Feature\Profile;

use App\Enums\GhanaRegion;
use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_shows_empty_details_and_business_fields_only_for_business_roles(): void
    {
        $household = User::factory()->create()->assignRole(RoleName::Household);
        $recycler = User::factory()->create()->assignRole(RoleName::Recycler);

        $this->actingAs($household)->get('/profile')->assertInertia(fn (Assert $p) => $p
            ->component('Profile/Edit')
            ->where('details.region', '')
            ->where('isBusiness', false)
            ->has('regionOptions', 16)
            ->has('verifications', 0));

        $this->actingAs($recycler)->get('/profile')->assertInertia(fn (Assert $p) => $p
            ->where('isBusiness', true)
            ->has('verifications', 1)
            ->where('verifications.0.role.value', 'recycler')
            ->where('verifications.0.latest', null)
            ->where('verifications.0.can_apply', true));
    }

    public function test_user_saves_and_updates_their_details(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Artisan);

        $this->actingAs($user)->patch('/profile/details', [
            'region' => 'greater_accra',
            'town' => 'Madina',
            'address' => 'Near the Zongo junction',
            'gps_address' => 'ga-123-4567',
            'business_name' => 'Ama Weaves',
            'bio' => 'Bags from recycled sachets.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $profile = $user->fresh()->profile;
        $this->assertSame(GhanaRegion::GreaterAccra, $profile->region);
        $this->assertSame('GA-123-4567', $profile->gps_address);
        $this->assertSame('Madina, Greater Accra', $profile->shortLocation());
        $this->assertTrue($profile->hasLocation());

        $this->actingAs($user)->patch('/profile/details', ['region' => 'ashanti', 'town' => 'Kumasi', 'address' => 'Adum'])->assertSessionHasNoErrors();
        $this->assertSame(1, $user->profile()->count());
        $this->assertSame('Kumasi', $user->fresh()->profile->town);
    }

    public function test_details_are_validated(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Household);

        $this->actingAs($user)->patch('/profile/details', ['region' => 'lagos', 'gps_address' => '12345'])
            ->assertSessionHasErrors(['region', 'gps_address']);
        $this->assertNull($user->fresh()->profile);

    }

    public function test_guests_cannot_save_details(): void
    {
        $this->patch('/profile/details', ['town' => 'Tema'])->assertRedirect('/login');
        $this->assertDatabaseCount('profiles', 0);
    }
}
