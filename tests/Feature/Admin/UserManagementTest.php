<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Admin One'])->assignRole(RoleName::Admin);
    }

    public function test_admin_pages_are_blocked_for_everyone_else(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Buyer);
        $other = User::factory()->create();

        $this->get('/admin/users')->assertRedirect('/login');
        foreach (['/admin/users', "/admin/users/{$other->id}", '/admin/audit-log'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs($user)->post("/admin/users/{$other->id}/suspension", ['reason' => 'Not allowed'])->assertForbidden();
        $this->actingAs($user)->post("/admin/users/{$user->id}/roles", ['role' => 'admin'])->assertForbidden();

        $this->assertFalse($other->fresh()->isSuspended());
        $this->assertFalse($user->fresh()->hasRole(RoleName::Admin));
    }

    public function test_admin_can_search_and_filter_users(): void
    {
        User::factory()->create(['name' => 'Ama Mensah', 'phone' => '0241234567'])->assignRole(RoleName::Household);
        User::factory()->create(['name' => 'Kofi Boateng'])->assignRole(RoleName::Collector);
        User::factory()->create(['name' => 'Yaw Suspended'])->assignRole(RoleName::Collector)->suspend();

        $this->actingAs($this->admin)->get('/admin/users?search=Ama')
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Users/Index')
                ->has('users.data', 1)->where('users.data.0.name', 'Ama Mensah')->where('users.data.0.phone', '024 123 4567'));

        $this->actingAs($this->admin)->get('/admin/users?search=024+123+4567')
            ->assertInertia(fn (Assert $p) => $p->has('users.data', 1));

        $this->actingAs($this->admin)->get('/admin/users?role=collector')
            ->assertInertia(fn (Assert $p) => $p->has('users.data', 2));

        $this->actingAs($this->admin)->get('/admin/users?role=collector&status=suspended')
            ->assertInertia(fn (Assert $p) => $p->has('users.data', 1)->where('users.data.0.status', 'suspended')->where('counts.suspended', 1));

        $this->actingAs($this->admin)->get('/admin/users?role=nonsense')->assertSessionHasErrors('role');
    }

    public function test_admin_sees_a_users_roles_and_history(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Recycler);

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/roles", ['role' => 'buyer'])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get("/admin/users/{$user->id}")
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Users/Show')
                ->where('person.roles.0.value', 'recycler')
                ->where('person.roles.0.assigned_by', null)
                ->where('person.roles.1.value', 'buyer')
                ->where('person.roles.1.assigned_by', 'Admin One')
                ->where('history.0.action', 'user.role_granted')
                ->where('history.0.by.name', 'Admin One')
                ->where('person.is_me', false));
    }

    public function test_suspending_signs_the_user_out_and_is_audited(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create()->assignRole(RoleName::Buyer);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/suspension", ['reason' => 'Fake listings reported'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->isSuspended());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        $log = AuditLog::where('action', 'user.suspended')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertSame('Fake listings reported', $log->metadata['reason']);
    }

    public function test_a_suspended_user_is_signed_out_even_on_pages_without_role_checks(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Buyer);
        $user->suspend();

        $this->actingAs($user)->get('/orders')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_suspension_needs_a_reason(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/suspension", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertFalse($user->fresh()->isSuspended());
    }

    public function test_reinstating_lets_them_back_in(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Buyer);
        $user->suspend();

        $this->actingAs($this->admin)->delete("/admin/users/{$user->id}/suspension", ['note' => 'Appeal accepted'])->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->isSuspended());
        $this->assertSame('Appeal accepted', AuditLog::where('action', 'user.reinstated')->sole()->metadata['note']);
    }

    public function test_admin_cannot_lock_themselves_or_the_platform_out(): void
    {
        $this->actingAs($this->admin)->post("/admin/users/{$this->admin->id}/suspension", ['reason' => 'Testing myself'])
            ->assertSessionHasErrors('general');
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}/roles/admin")->assertSessionHasErrors('role');

        // A second admin cannot suspend or demote the only other active admin.
        $second = User::factory()->create()->assignRole(RoleName::Admin);
        $second->suspend();
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}/roles/admin")->assertSessionHasErrors('role');

        $this->assertFalse($this->admin->fresh()->isSuspended());
        $this->assertTrue($this->admin->fresh()->hasRole(RoleName::Admin));
        $this->assertSame(0, AuditLog::count());
    }

    public function test_with_two_admins_one_can_suspend_the_other(): void
    {
        $second = User::factory()->create()->assignRole(RoleName::Admin);

        $this->actingAs($this->admin)->post("/admin/users/{$second->id}/suspension", ['reason' => 'Left the company'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($second->fresh()->isSuspended());
    }

    public function test_granting_and_removing_roles(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Household);
        $user->switchRole(RoleName::Household);

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/roles", ['role' => 'collector'])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->hasRole(RoleName::Collector));

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/roles", ['role' => 'collector'])->assertSessionHasErrors('role');
        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/roles", ['role' => 'king'])->assertSessionHasErrors('role');

        $this->actingAs($this->admin)->delete("/admin/users/{$user->id}/roles/household")->assertSessionHasNoErrors();
        $fresh = $user->fresh();
        $this->assertFalse($fresh->hasRole(RoleName::Household));
        $this->assertNull($fresh->getRawOriginal('active_role'));

        $this->assertSame(['user.role_granted', 'user.role_removed'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_a_new_role_does_not_change_the_dashboard_they_see(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Buyer); // never switched, so active_role is empty

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/roles", ['role' => 'household']);

        $this->assertSame(RoleName::Buyer, $user->fresh()->activeRole());
    }

    public function test_admin_can_confirm_an_email_by_hand(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/email-verified")->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame('user.email_confirmed_by_admin', AuditLog::sole()->action);
        $this->actingAs(User::factory()->create()->assignRole(RoleName::Buyer))->post("/admin/users/{$user->id}/email-verified")->assertForbidden();
    }

    public function test_audit_log_page_lists_and_filters_entries(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/roles", ['role' => 'buyer']);
        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/suspension", ['reason' => 'Spam messages']);

        $this->actingAs($this->admin)->get('/admin/audit-log')
            ->assertInertia(fn (Assert $p) => $p->component('Admin/AuditLogs/Index')
                ->has('logs.data', 2)
                ->where('logs.data.0.action', 'user.suspended')
                ->where('logs.data.0.subject.type', 'User')
                ->where('actionGroups', ['user']));

        $this->actingAs($this->admin)->get('/admin/audit-log?action=order')
            ->assertInertia(fn (Assert $p) => $p->has('logs.data', 0));
    }
}
