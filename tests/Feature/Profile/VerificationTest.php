<?php

namespace Tests\Feature\Profile;

use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\Profile;
use App\Models\User;
use App\Models\Verification;
use App\Notifications\VerificationReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $this->admin = User::factory()->create()->assignRole(RoleName::Admin);
    }

    private function recycler(): User
    {
        $user = User::factory()->create()->assignRole(RoleName::Recycler);
        Profile::factory()->business('Accra Plastics Ltd')->for($user)->create();

        return $user;
    }

    private function submit(User $user, array $overrides = [])
    {
        return $this->actingAs($user)->post('/profile/verifications', [
            'role' => 'recycler',
            'id_type' => 'business_registration',
            'id_number' => 'cs123456789',
            'document' => UploadedFile::fake()->create('certificate.pdf', 200, 'application/pdf'),
            ...$overrides,
        ]);
    }

    public function test_recycler_submits_documents_and_they_are_stored_privately(): void
    {
        $user = $this->recycler();

        $this->submit($user)->assertSessionHasNoErrors()->assertRedirect();

        $v = Verification::sole();
        $this->assertSame(VerificationStatus::Pending, $v->status);
        $this->assertSame(RoleName::Recycler, $v->role);
        $this->assertSame('CS123456789', $v->id_number);
        $this->assertSame('certificate.pdf', $v->document_name);
        $this->assertStringStartsWith("verifications/{$user->id}/", $v->document_path);
        Storage::disk('local')->assertExists($v->document_path);
        $this->assertFalse($user->isVerifiedFor(RoleName::Recycler));
        $this->assertDatabaseHas('audit_logs', ['action' => 'verification.submitted', 'subject_id' => $v->id, 'user_id' => $user->id]);

        $this->actingAs($user)->get('/profile')->assertInertia(fn (Assert $p) => $p
            ->where('verifications.0.latest.status', 'pending')
            ->where('verifications.0.can_apply', false));
    }

    public function test_submission_rules(): void
    {
        $user = $this->recycler();

        // Not a role that needs checking, or a role they don't hold.
        $this->submit($user, ['role' => 'buyer'])->assertSessionHasErrors('role');
        $this->submit($user, ['role' => 'collector'])->assertSessionHasErrors('role');

        // Bad file types and sizes.
        $this->submit($user, ['document' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('document');
        $this->submit($user, ['document' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])->assertSessionHasErrors('document');

        // Only one open request at a time.
        $this->submit($user)->assertSessionHasNoErrors();
        $this->submit($user)->assertSessionHasErrors('role');
        $this->assertSame(1, Verification::count());
        $this->assertCount(1, Storage::disk('local')->allFiles("verifications/{$user->id}"));

        // Location is needed first; recyclers need a company name.
        $noProfile = User::factory()->create()->assignRole(RoleName::Collector);
        $this->submit($noProfile, ['role' => 'collector'])->assertSessionHasErrors('role');
        $noName = User::factory()->create()->assignRole(RoleName::Recycler);
        Profile::factory()->for($noName)->create();
        $this->submit($noName)->assertSessionHasErrors('role');
        $this->assertSame(1, Verification::count());
    }

    public function test_admin_approves_and_the_person_is_verified(): void
    {
        $user = $this->recycler();
        $this->submit($user);
        $v = Verification::sole();

        $this->actingAs($this->admin)->get('/admin/verifications')->assertInertia(fn (Assert $p) => $p
            ->component('Admin/Verifications/Index')
            ->has('verifications.data', 1)
            ->where('verifications.data.0.business_name', 'Accra Plastics Ltd')
            ->where('pendingCount', 1));

        $this->actingAs($this->admin)->get("/admin/verifications/{$v->id}")->assertInertia(fn (Assert $p) => $p
            ->component('Admin/Verifications/Show')
            ->where('verification.id_number', 'CS123456789')
            ->where('verification.is_mine', false)
            ->where('profile.business_name', 'Accra Plastics Ltd'));

        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/approve")->assertSessionHasNoErrors()->assertRedirect('/admin/verifications');

        $v->refresh();
        $this->assertSame(VerificationStatus::Approved, $v->status);
        $this->assertSame($this->admin->id, $v->reviewed_by);
        $this->assertTrue($user->fresh()->isVerifiedFor(RoleName::Recycler));
        $this->assertTrue($user->fresh()->isVerifiedFor('recycler'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'verification.approved', 'subject_id' => $v->id, 'user_id' => $this->admin->id]);
        Notification::assertSentTo($user, VerificationReviewed::class);

        // Can't review twice, and can't apply again while approved.
        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/reject", ['note' => 'Changed my mind'])->assertSessionHasErrors('general');
        $this->submit($user)->assertSessionHasErrors('role');

        $this->actingAs($user)->get('/profile')->assertInertia(fn (Assert $p) => $p
            ->where('auth.active_role.needs_verification', true)
            ->where('auth.active_role.verified', true));
    }

    public function test_rejection_needs_a_reason_and_the_person_can_try_again(): void
    {
        $user = $this->recycler();
        $this->submit($user);
        $v = Verification::sole();

        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/reject", ['note' => ''])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/reject", ['note' => 'The certificate is blurry.'])->assertSessionHasNoErrors();

        $this->assertSame(VerificationStatus::Rejected, $v->fresh()->status);
        $this->assertFalse($user->fresh()->isVerifiedFor(RoleName::Recycler));

        $this->actingAs($user)->get('/profile')->assertInertia(fn (Assert $p) => $p
            ->where('verifications.0.latest.status', 'rejected')
            ->where('verifications.0.latest.review_note', 'The certificate is blurry.')
            ->where('verifications.0.latest.reviewer', null)
            ->where('verifications.0.can_apply', true)
            ->where('auth.active_role.verified', false));

        $this->submit($user)->assertSessionHasNoErrors();
        $this->assertSame(2, Verification::count());
    }

    public function test_admin_can_revoke_an_approval(): void
    {
        $user = $this->recycler();
        $v = Verification::factory()->approved()->for($user)->create(['role' => RoleName::Recycler]);
        $this->assertTrue($user->isVerifiedFor(RoleName::Recycler));

        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/revoke", ['note' => 'x'])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/revoke", ['note' => 'Business closed down.'])->assertSessionHasNoErrors();

        $this->assertSame(VerificationStatus::Revoked, $v->fresh()->status);
        $this->assertFalse($user->fresh()->isVerifiedFor(RoleName::Recycler));
        $this->assertTrue(AuditLog::where('action', 'verification.revoked')->exists());
    }

    public function test_admins_cannot_review_their_own_verification(): void
    {
        $this->admin->assignRole(RoleName::Artisan);
        $v = Verification::factory()->for($this->admin)->create(['role' => RoleName::Artisan]);

        $this->actingAs($this->admin)->post("/admin/verifications/{$v->id}/approve")->assertSessionHasErrors('general');
        $this->assertSame(VerificationStatus::Pending, $v->fresh()->status);
    }

    public function test_documents_are_only_shown_to_the_owner_and_admins(): void
    {
        $user = $this->recycler();
        $this->submit($user);
        $v = Verification::sole();
        $other = $this->recycler();

        $this->actingAs($user)->get("/profile/verifications/{$v->id}/document")->assertOk()->assertHeader('Cache-Control');
        $this->actingAs($other)->get("/profile/verifications/{$v->id}/document")->assertForbidden();
        $this->actingAs($other)->get("/admin/verifications/{$v->id}/document")->assertForbidden();
        $this->actingAs($this->admin)->get("/admin/verifications/{$v->id}/document")->assertOk();
    }

    public function test_only_admins_reach_the_review_pages(): void
    {
        $user = $this->recycler();
        $v = Verification::factory()->for($user)->create(['role' => RoleName::Recycler]);

        foreach (['/admin/verifications', "/admin/verifications/{$v->id}"] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs($user)->post("/admin/verifications/{$v->id}/approve")->assertForbidden();
        $this->assertSame(VerificationStatus::Pending, $v->fresh()->status);
    }

    public function test_roles_without_verification_count_as_verified_and_missing_roles_do_not(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Buyer);

        $this->assertTrue($user->isVerifiedFor(RoleName::Buyer));
        $this->assertFalse($user->isVerifiedFor(RoleName::Recycler));
        $this->assertFalse($user->isVerifiedFor('nonsense'));
    }

    public function test_verified_role_middleware(): void
    {
        Route::middleware(['web', 'auth', 'verified_role:recycler,artisan'])->get('/_test/verified', fn () => 'ok');

        $user = $this->recycler();
        $this->actingAs($user)->get('/_test/verified')->assertRedirect('/profile')->assertSessionHas('error');
        $this->actingAs($user)->getJson('/_test/verified')->assertForbidden();

        Verification::factory()->approved()->for($user)->create(['role' => RoleName::Recycler]);
        $this->actingAs($user->fresh())->get('/_test/verified')->assertOk()->assertSee('ok');
    }

    public function test_deleting_an_account_removes_its_documents(): void
    {
        $user = $this->recycler();
        $this->submit($user);
        $path = Verification::sole()->document_path;

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        Storage::disk('local')->assertMissing($path);
        $this->assertSame(0, Verification::count());
    }
}
