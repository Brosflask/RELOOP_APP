<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_who_did_what_to_which_model(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create();

        $log = app(AuditService::class)->record($actor->id, 'user.role_granted', $subject, [
            'role' => RoleName::Buyer,
            'password' => 'secret',
            'nested' => ['token' => 'x', 'kept' => 1],
        ]);

        $log->refresh();
        $this->assertSame($actor->id, $log->user_id);
        $this->assertSame('user.role_granted', $log->action);
        $this->assertSame($subject->getMorphClass(), $log->subject_type);
        $this->assertSame($subject->id, $log->subject_id);
        $this->assertSame(['role' => 'buyer', 'nested' => ['kept' => 1]], $log->metadata);
        $this->assertTrue($log->subject->is($subject));
    }

    public function test_system_actions_and_plain_objects_are_allowed(): void
    {
        $log = app(AuditService::class)->record(null, 'payments.reconciled', new \stdClass, []);

        $this->assertNull($log->user_id);
        $this->assertSame('stdClass', $log->subject_type);
        $this->assertNull($log->subject_id);
        $this->assertNull($log->metadata);
    }

    public function test_entries_cannot_be_changed_or_deleted(): void
    {
        $log = app(AuditService::class)->record(null, 'test.made', new \stdClass);

        try {
            $log->update(['action' => 'test.changed']);
            $this->fail('Update should throw.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_adding_a_role_to_your_own_account_is_audited(): void
    {
        $user = User::factory()->create()->assignRole(RoleName::Household);

        $this->actingAs($user)->post('/profile/roles', ['role' => 'buyer'])->assertSessionHasNoErrors();

        $log = AuditLog::sole();
        $this->assertSame('user.role_added_by_self', $log->action);
        $this->assertSame($user->id, $log->user_id);
    }
}
