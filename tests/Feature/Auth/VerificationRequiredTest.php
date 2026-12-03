<?php

namespace Tests\Feature\Auth;

use App\Enums\CollectionStatus;
use App\Enums\RoleName;
use App\Models\CollectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Collectors, recyclers and artisans must be approved by an admin before they
 * can act (take pickups, receive batches, process, sell). Everyone must have
 * confirmed their email before using the app.
 */
class VerificationRequiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_collector_can_look_but_not_take_jobs(): void
    {
        $collector = User::factory()->create()->assignRole(RoleName::Collector);
        $request = CollectionRequest::factory()->create();

        $this->actingAs($collector)->get(route('collector.dashboard'))->assertOk();

        $this->actingAs($collector)->post(route('collector.jobs.accept', $request))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');
        $this->assertSame(CollectionStatus::Pending, $request->fresh()->status);

        $this->actingAs($collector)->post(route('collector.records.store'), [])->assertRedirect(route('profile.edit'));
        $this->actingAs($collector)->post(route('collector.batches.store'), [])->assertRedirect(route('profile.edit'));
    }

    public function test_a_pending_or_rejected_verification_is_not_enough(): void
    {
        $collector = User::factory()->create()->assignRole(RoleName::Collector);
        $collector->verifications()->create([
            'role' => RoleName::Collector, 'status' => 'pending', 'id_type' => 'ghana_card',
            'id_number' => 'GHA-000000001-1', 'document_path' => 'x.pdf', 'document_name' => 'x.pdf',
        ]);
        $request = CollectionRequest::factory()->create();

        $this->actingAs($collector)->post(route('collector.jobs.accept', $request))->assertRedirect(route('profile.edit'));
    }

    public function test_verified_collector_can_take_jobs(): void
    {
        $collector = User::factory()->verifiedAs(RoleName::Collector)->create();
        $request = CollectionRequest::factory()->create();

        $this->actingAs($collector)->post(route('collector.jobs.accept', $request))->assertSessionHasNoErrors();
        $this->assertSame(CollectionStatus::Assigned, $request->fresh()->status);
    }

    public function test_unverified_sellers_cannot_create_or_publish_listings(): void
    {
        $recycler = User::factory()->create()->assignRole(RoleName::Recycler);
        $artisan = User::factory()->create()->assignRole(RoleName::Artisan);

        $this->actingAs($recycler)->post(route('listings.store-raw-material'), [])->assertRedirect(route('profile.edit'));
        $this->actingAs($recycler)->post(route('recycler.processing.store'), [])->assertRedirect(route('profile.edit'));
        $this->actingAs($artisan)->post(route('listings.store-product'), [])->assertRedirect(route('profile.edit'));
    }

    public function test_verification_for_one_role_does_not_cover_another(): void
    {
        $user = User::factory()->verifiedAs(RoleName::Collector)->create()->assignRole(RoleName::Recycler);

        $this->actingAs($user)->post(route('recycler.processing.store'), [])->assertRedirect(route('profile.edit'));
    }

    public function test_email_confirmation_is_off_by_default(): void
    {
        $user = User::factory()->unverified()->create()->assignRole(RoleName::Buyer);

        $this->actingAs($user)->get('/orders')->assertOk();
    }

    public function test_unconfirmed_email_is_sent_to_the_verify_email_page_when_required(): void
    {
        config(['auth.require_email_verification' => true]);
        $user = User::factory()->unverified()->create()->assignRole(RoleName::Buyer);

        foreach (['/dashboard', '/orders', '/messages', '/buyer/dashboard', '/community'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('verification.notice'));
        }

        // Profile stays open so they can fix a mistyped email address.
        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_public_pages_stay_open_to_guests(): void
    {
        $this->get('/')->assertOk();
        $this->get('/marketplace')->assertOk();
    }
}
