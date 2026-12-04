<?php

namespace Tests\Feature\Profile;

use App\Enums\ListingStatus;
use App\Enums\RoleName;
use App\Models\Cheer;
use App\Models\CollectionRecord;
use App\Models\Listing;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Developer 1: community feed, cheers, product journey stories and public maker pages.
class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        User::factory()->create()->assignRole(RoleName::Admin);
        $this->seed(DemoDataSeeder::class);
    }

    private function demo(string $name): User
    {
        return User::where('email', "{$name}@demo.reloop.test")->firstOrFail();
    }

    private function tote(): Listing
    {
        return Listing::where('seller_id', $this->demo('artisan')->id)->where('status', ListingStatus::Active->value)->firstOrFail();
    }

    public function test_feed_shows_real_activity_and_keeps_households_private(): void
    {
        $household = $this->demo('household');

        $response = $this->actingAs($this->demo('buyer'))->get(route('community.index'))->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Community/Index')
            ->where('posts', fn ($posts) => collect($posts)->pluck('type')->unique()->sort()->values()->all() === ['pickup', 'post', 'product', 'recycling']));

        $pickup = collect($response->viewData('page')['props']['posts'])->firstWhere('type', 'pickup');
        $this->assertSame(strtok($household->name, ' '), $pickup['actor']['name'], 'first name only');
        $this->assertNull($pickup['actor']['user_id'], 'no link to a household profile');
        $this->assertStringNotContainsString(explode(' ', $household->name)[1], json_encode($response->viewData('page')['props']['posts']));
    }

    public function test_guests_cannot_see_the_feed(): void
    {
        $this->get(route('community.index'))->assertRedirect(route('login'));
    }

    public function test_cheering_toggles_and_counts(): void
    {
        $buyer = $this->demo('buyer');
        $tote = $this->tote();

        $this->actingAs($buyer)->post(route('community.cheer'), ['type' => 'product', 'id' => $tote->id])->assertRedirect();
        $this->actingAs($this->demo('household'))->post(route('community.cheer'), ['type' => 'product', 'id' => $tote->id]);
        $this->assertSame(2, Cheer::where('subject_type', 'product')->where('subject_id', $tote->id)->count());

        $this->actingAs($buyer)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page
            ->where('posts', fn ($posts) => ($p = collect($posts)->firstWhere('key', "product-{$tote->id}")) && $p['cheers'] === 2 && $p['cheered'] === true));

        // Second tap takes it back.
        $this->actingAs($buyer)->post(route('community.cheer'), ['type' => 'product', 'id' => $tote->id]);
        $this->assertSame(1, Cheer::where('subject_type', 'product')->where('subject_id', $tote->id)->count());
    }

    public function test_cheers_only_on_real_posts(): void
    {
        $user = $this->demo('buyer');
        $requestId = CollectionRecord::whereNotNull('collection_request_id')->value('collection_request_id');

        $this->actingAs($user)->post(route('community.cheer'), ['type' => 'pickup', 'id' => $requestId])->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('community.cheer'), ['type' => 'users', 'id' => 1])->assertSessionHasErrors('type');
        $this->actingAs($user)->post(route('community.cheer'), ['type' => 'product', 'id' => 999999])->assertSessionHasErrors('id');
    }

    public function test_journey_tells_the_tote_bag_story_without_household_details(): void
    {
        $tote = $this->tote();

        $response = $this->get(route('trace.journey', $tote))->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Community/Journey')
            ->where('listing.id', $tote->id)
            ->where('steps', fn ($steps) => collect($steps)->pluck('kind')->all() === ['home', 'pickup', 'recycle', 'made']));

        $json = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString($this->demo('household')->name, $json);
        $this->assertStringNotContainsString('Zongo Junction', $json);
    }

    public function test_journey_of_a_draft_listing_is_not_found(): void
    {
        $tote = $this->tote();
        $tote->forceFill(['status' => ListingStatus::Draft->value])->save();

        $this->get(route('trace.journey', $tote))->assertNotFound();
    }

    public function test_maker_page_is_public_but_households_have_none(): void
    {
        $artisan = $this->demo('artisan');

        $this->get(route('people.show', $artisan))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Community/Person')
            ->where('person.verified', true)
            ->where('person.role', 'artisan')
            ->where('stats.impact_label', 'plastic reused')
            ->has('listings', 1)
            ->where('badges.0.earned', true));

        $this->get(route('people.show', $this->demo('household')))->assertNotFound();
        $this->get(route('people.show', $this->demo('buyer')))->assertNotFound();
    }
}
