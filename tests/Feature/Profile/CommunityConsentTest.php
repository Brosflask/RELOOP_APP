<?php

namespace Tests\Feature\Profile;

use App\Enums\CollectionRecordStatus;
use App\Enums\MaterialType;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\CollectionRecord;
use App\Models\CollectionRequest;
use App\Models\CommunityPost;
use App\Models\Listing;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Developer 1: nobody's activity shows in Community without their consent; people can also write posts.
class CommunityConsentTest extends TestCase
{
    use RefreshDatabase;

    private User $household;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->household = User::factory()->withRole('household')->create(['name' => 'Ama Mensah']);
        $this->viewer = User::factory()->withRole('buyer')->create();
    }

    /** A confirmed pickup from Ama, as the collection module would leave it. */
    private function confirmedPickup(): CollectionRequest
    {
        $collector = User::factory()->verifiedAs('collector')->create();
        $request = CollectionRequest::factory()->create(['household_id' => $this->household->id, 'collector_id' => $collector->id, 'area' => 'Madina']);
        CollectionRecord::factory()->create([
            'collection_request_id' => $request->id, 'household_id' => $this->household->id, 'collector_id' => $collector->id,
            'material_type' => MaterialType::Pet, 'actual_weight_kg' => '4.500',
            'status' => CollectionRecordStatus::Confirmed, 'confirmed_at' => now(),
        ]);

        return $request;
    }

    private function feedTypes(User $as): array
    {
        $posts = $this->actingAs($as)->get(route('community.index'))->viewData('page')['props']['posts'];

        return collect($posts)->pluck('type')->all();
    }

    public function test_new_accounts_are_asked_and_nothing_is_posted_until_they_share(): void
    {
        $this->assertSame('ask', $this->household->fresh()->activity_sharing->value);
        $request = $this->confirmedPickup();

        $this->assertSame([], $this->feedTypes($this->viewer), 'not public without consent');
        $this->actingAs($this->household)->get(route('community.index'))
            ->assertInertia(fn (Assert $page) => $page->has('pending', 1)->where('pending.0.type', 'pickup')->where('pending.0.id', $request->id));

        $this->actingAs($this->household)->post(route('community.activity.decide'), ['type' => 'pickup', 'id' => $request->id, 'share' => true])->assertSessionHasNoErrors();
        $this->assertSame(['pickup'], $this->feedTypes($this->viewer));
        $this->actingAs($this->household)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page->has('pending', 0)->where('posts.0.is_mine', true));

        // Taking it back hides it again.
        $this->actingAs($this->household)->post(route('community.activity.decide'), ['type' => 'pickup', 'id' => $request->id, 'share' => false]);
        $this->assertSame([], $this->feedTypes($this->viewer));
    }

    public function test_skipping_keeps_it_private_and_removes_the_card(): void
    {
        $request = $this->confirmedPickup();
        $this->actingAs($this->household)->post(route('community.activity.decide'), ['type' => 'pickup', 'id' => $request->id, 'share' => false]);

        $this->assertSame([], $this->feedTypes($this->viewer));
        $this->actingAs($this->household)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page->has('pending', 0));
    }

    public function test_only_the_owner_can_share_their_activity(): void
    {
        $request = $this->confirmedPickup();

        $this->actingAs($this->viewer)->post(route('community.activity.decide'), ['type' => 'pickup', 'id' => $request->id, 'share' => true])
            ->assertSessionHasErrors('id');
        $this->assertSame([], $this->feedTypes($this->viewer));
    }

    public function test_automatic_and_never_settings(): void
    {
        $request = $this->confirmedPickup();

        $this->actingAs($this->household)->patch(route('profile.sharing.update'), ['activity_sharing' => 'automatic'])->assertSessionHasNoErrors();
        $this->assertSame(['pickup'], $this->feedTypes($this->viewer));
        $this->actingAs($this->household)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page->has('pending', 0));

        // Never hides everything, even what was shared before.
        $this->actingAs($this->household)->post(route('community.activity.decide'), ['type' => 'pickup', 'id' => $request->id, 'share' => true]);
        $this->actingAs($this->household)->patch(route('profile.sharing.update'), ['activity_sharing' => 'never']);
        $this->assertSame([], $this->feedTypes($this->viewer));

        $this->actingAs($this->household)->patch(route('profile.sharing.update'), ['activity_sharing' => 'loud'])->assertSessionHasErrors('activity_sharing');
        $this->actingAs($this->household)->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page->where('sharing', 'never')->has('sharingOptions', 3));
    }

    public function test_hidden_activity_cannot_be_cheered(): void
    {
        $request = $this->confirmedPickup();

        $this->actingAs($this->viewer)->post(route('community.cheer'), ['type' => 'pickup', 'id' => $request->id])->assertSessionHasErrors('id');
    }

    public function test_people_write_posts_with_a_photo_and_delete_them(): void
    {
        $artisan = User::factory()->verifiedAs('artisan')->create(['name' => 'Abena Darko']);
        $product = Listing::factory()->finishedProduct(5)->create(['seller_id' => $artisan->id]);

        $this->actingAs($this->household)->post(route('community.posts.store'), ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($artisan)->post(route('community.posts.store'), [
            'body' => 'Workshop day!', 'photo' => UploadedFile::fake()->image('class.jpg', 1600, 1200), 'listing_id' => $product->id,
        ])->assertSessionHasNoErrors();

        $post = CommunityPost::sole();
        Storage::disk('public')->assertExists($post->image_path);
        $this->actingAs($this->viewer)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page
            ->where('posts.0.type', 'post')->where('posts.0.body', 'Workshop day!')
            ->where('posts.0.actor.name', 'Abena Darko')->where('posts.0.listing.id', $product->id)
            ->where('posts.0.is_mine', false)->where('posts.0.can_remove', false));

        // Cheers work on posts too.
        $this->actingAs($this->viewer)->post(route('community.cheer'), ['type' => 'post', 'id' => $post->id])->assertSessionHasNoErrors();

        $this->actingAs($this->viewer)->delete(route('community.posts.destroy', $post))->assertSessionHasErrors('post');
        $this->actingAs($artisan)->delete(route('community.posts.destroy', $post))->assertSessionHasNoErrors();
        $this->assertModelMissing($post);
        Storage::disk('public')->assertMissing($post->image_path);
    }

    public function test_admins_can_remove_a_post_and_it_is_audited(): void
    {
        $post = CommunityPost::create(['user_id' => $this->household->id, 'body' => 'Spam']);
        $admin = User::factory()->withRole(RoleName::Admin)->create();

        $this->actingAs($admin)->get(route('community.index'))->assertInertia(fn (Assert $page) => $page->where('posts.0.can_remove', true));
        $this->actingAs($admin)->delete(route('community.posts.destroy', $post))->assertSessionHasNoErrors();
        $this->assertModelMissing($post);
        $this->assertSame('community_post.removed_by_admin', AuditLog::sole()->action);
    }
}
