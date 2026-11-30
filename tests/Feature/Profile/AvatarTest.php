<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Developer 1: profile pictures.
class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_upload_is_cropped_to_a_small_square_jpeg(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('me.png', 1600, 900)])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $path = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($path);
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([320, 320, IMAGETYPE_JPEG], [$width, $height, $type]);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.avatar_url', Storage::disk('public')->url($path)));
    }

    public function test_a_new_picture_replaces_the_old_file_and_remove_deletes_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('a.jpg', 400, 400)]);
        $first = $user->fresh()->avatar_path;

        $this->actingAs($user)->post(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('b.jpg', 400, 400)]);
        $second = $user->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($user)->delete(route('profile.avatar.destroy'))->assertRedirect();
        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_only_images_are_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_deleting_the_account_deletes_the_picture(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->image('a.jpg', 400, 400)]);
        $path = $user->fresh()->avatar_path;

        $user->fresh()->delete();

        Storage::disk('public')->assertMissing($path);
    }
}
