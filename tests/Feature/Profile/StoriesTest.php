<?php

namespace Tests\Feature\Profile;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\Story;
use App\Models\StoryReaction;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Developer 1: people's stories (text on a colour card, or a photo), 24 hours long.
class StoriesTest extends TestCase
{
    use RefreshDatabase;

    private User $artisan;

    private User $household;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->artisan = User::factory()->verifiedAs('artisan')->create(['name' => 'Abena Darko']);
        $this->household = User::factory()->withRole('household')->create(['name' => 'Ama Mensah']);
    }

    public function test_anyone_signed_in_can_share_a_text_story_with_a_chosen_colour(): void
    {
        $this->actingAs($this->household)->get(route('stories.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Stories/Create')
                ->where('default_background', 'charcoal')
                ->has('backgrounds', 11)
                ->where('backgrounds.10.value', 'reloop'));

        $this->actingAs($this->household)->post(route('stories.store'), [
            'kind' => 'text', 'body' => 'Sorted my bottles today!', 'background' => 'terracotta', 'font' => 'serif',
        ])->assertRedirect(route('community.index'))->assertSessionHasNoErrors();

        $story = Story::sole();
        $this->assertSame('terracotta', $story->background->value);
        $this->assertSame('serif', $story->font->value);
        $this->assertEqualsWithDelta(now()->addDay()->timestamp, $story->expires_at->timestamp, 5);

        // Without a colour, the card is charcoal, never brand green.
        $this->actingAs($this->household)->post(route('stories.store'), ['kind' => 'text', 'body' => 'Second one']);
        $this->assertSame('charcoal', Story::latest('id')->first()->background->value);
    }

    public function test_text_stories_need_words_and_photo_stories_need_a_photo(): void
    {
        $this->actingAs($this->household)->post(route('stories.store'), ['kind' => 'text', 'body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($this->household)->post(route('stories.store'), ['kind' => 'photo'])->assertSessionHasErrors('photo');
        $this->actingAs($this->household)->post(route('stories.store'), ['kind' => 'text', 'body' => 'x', 'background' => 'neon'])->assertSessionHasErrors('background');
        $this->actingAs($this->household)->post(route('stories.store'), ['kind' => 'text', 'body' => str_repeat('a', 251)])->assertSessionHasErrors('body');
        $this->assertSame(0, Story::count());
    }

    public function test_photo_stories_are_shrunk_for_mobile_data(): void
    {
        $this->actingAs($this->artisan)->post(route('stories.store'), [
            'kind' => 'photo', 'photo' => UploadedFile::fake()->image('workshop.jpg', 2400, 1600), 'caption' => 'New weave pattern',
        ])->assertSessionHasNoErrors();

        $story = Story::sole();
        Storage::disk('public')->assertExists($story->image_path);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($story->image_path));
        $this->assertSame(1080, max($width, $height));
        $this->assertSame('New weave pattern', $story->caption);
    }

    public function test_sellers_can_only_tag_their_own_live_products(): void
    {
        $mine = Listing::factory()->finishedProduct(5)->create(['seller_id' => $this->artisan->id]);
        $someoneElses = Listing::factory()->finishedProduct(5)->create();

        $this->actingAs($this->artisan)->post(route('stories.store'), ['kind' => 'text', 'body' => 'Fresh stock', 'listing_id' => $someoneElses->id])
            ->assertSessionHasErrors('listing_id');
        $this->actingAs($this->artisan)->post(route('stories.store'), ['kind' => 'text', 'body' => 'Fresh stock', 'listing_id' => $mine->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->household)->get(route('stories.show', $this->artisan))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('stories.0.listing.id', $mine->id));
    }

    public function test_the_strip_shows_unseen_rings_until_the_story_is_seen(): void
    {
        $story = Story::factory()->create(['user_id' => $this->artisan->id]);
        Story::factory()->expired()->create(['user_id' => $this->household->id]);

        $this->actingAs($this->household)->get(route('community.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('stories', 1)
                ->where('stories.0.author.name', 'Abena Darko')
                ->where('stories.0.author.badge', 'Maker')
                ->where('stories.0.has_unseen', true));

        $this->actingAs($this->household)->get(route('stories.show', $this->artisan))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Stories/Show')->where('stories.0.seen', false)->where('stories.0.stats', null));
        $this->actingAs($this->household)->post(route('stories.seen', $story))->assertNoContent();

        $this->actingAs($this->household)->get(route('community.index'))
            ->assertInertia(fn (Assert $page) => $page->where('stories.0.has_unseen', false));
    }

    public function test_households_are_named_by_first_name_only(): void
    {
        Story::factory()->create(['user_id' => $this->household->id]);

        $this->actingAs($this->artisan)->get(route('community.index'))
            ->assertInertia(fn (Assert $page) => $page->where('stories.0.author.name', 'Ama')->where('stories.0.author.public_page', false));
    }

    public function test_reactions_toggle_and_only_the_author_sees_the_counts(): void
    {
        $story = Story::factory()->create(['user_id' => $this->artisan->id]);

        $this->actingAs($this->household)->post(route('stories.react', $story), ['reaction' => 'love'])->assertSessionHasNoErrors();
        $this->assertSame('love', StoryReaction::sole()->reaction->value);
        $this->actingAs($this->household)->post(route('stories.react', $story), ['reaction' => 'clap']);
        $this->assertSame('clap', StoryReaction::sole()->reaction->value);

        $this->actingAs($this->artisan)->get(route('stories.show', $this->artisan))
            ->assertInertia(fn (Assert $page) => $page->where('stories.0.is_mine', true)
                ->where('stories.0.stats.views', 1)
                ->where('stories.0.stats.reactions.0.value', 'clap')
                ->where('stories.0.stats.reactions.0.count', 1));

        $this->actingAs($this->household)->post(route('stories.react', $story), ['reaction' => 'clap']);
        $this->assertSame(0, StoryReaction::count(), 'Tapping the same reaction takes it back');

        $this->actingAs($this->artisan)->post(route('stories.react', $story), ['reaction' => 'love'])->assertSessionHasErrors('reaction');
    }

    public function test_expired_stories_are_hidden_and_pruned_later(): void
    {
        $old = Story::factory()->create(['user_id' => $this->artisan->id, 'expires_at' => now()->subDays(3)]);
        Story::factory()->expired()->create(['user_id' => $this->artisan->id]);

        $this->actingAs($this->household)->get(route('stories.show', $this->artisan))->assertRedirect(route('community.index'));

        $this->artisan('model:prune', ['--model' => [Story::class]])->assertSuccessful();
        $this->assertModelMissing($old);
        $this->assertSame(1, Story::count(), 'Recently expired stories are kept for two days');
    }

    public function test_authors_delete_their_own_and_admins_remove_any_with_an_audit_entry(): void
    {
        $story = Story::factory()->create(['user_id' => $this->artisan->id]);
        $admin = User::factory()->withRole(RoleName::Admin)->create();

        $this->actingAs($this->household)->delete(route('stories.destroy', $story))->assertSessionHasErrors('story');
        $this->assertModelExists($story);

        $this->actingAs($admin)->delete(route('stories.destroy', $story))->assertRedirect(route('community.index'));
        $this->assertModelMissing($story);
        $this->assertSame('story.removed_by_admin', AuditLog::sole()->action);

        $own = Story::factory()->create(['user_id' => $this->household->id]);
        $this->actingAs($this->household)->delete(route('stories.destroy', $own))->assertRedirect(route('community.index'));
        $this->assertModelMissing($own);
    }

    public function test_suspended_people_and_guests_see_no_stories(): void
    {
        Story::factory()->create(['user_id' => $this->artisan->id]);
        $this->artisan->forceFill(['suspended_at' => now()])->save();

        $this->actingAs($this->household)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page->has('stories', 0));
        $this->actingAs($this->household)->get(route('stories.show', $this->artisan))->assertNotFound();

        auth()->logout();
        $this->get(route('stories.create'))->assertRedirect(route('login'));
    }
}
