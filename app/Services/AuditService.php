<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Developer 4. The one shared audit log for every module.
 *
 *     app(AuditService::class)->record($user?->id, 'batch.received', $batch, ['weight_kg' => '120.5']);
 *
 * - $userId: who did it (null for the system, a scheduled job or MTN).
 * - $action: "<thing>.<what happened>", lower case, e.g. user.suspended.
 * - $subject: the model it happened to (any object works; models are linked).
 * - $metadata: small facts worth keeping. Secrets are removed automatically.
 *
 * Recording never breaks the action being audited: if the write fails, the
 * entry goes to the error log instead and null is returned.
 */
class AuditService
{
    /** Keys never stored, at any depth. */
    private const SECRET_KEYS = ['password', 'password_confirmation', 'token', 'remember_token', 'api_key', 'secret', 'authorization', 'pin'];

    public function record(?int $userId, string $action, object $subject, array $metadata = []): ?AuditLog
    {
        $request = app()->runningInConsole() ? null : request();

        $entry = [
            'user_id' => $userId,
            'action' => Str::limit($action, 100, ''),
            'subject_type' => $subject instanceof Model ? $subject->getMorphClass() : $subject::class,
            'subject_id' => $subject instanceof Model ? $subject->getKey() : null,
            'metadata' => $this->clean($metadata) ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 255, '') : null,
        ];

        try {
            return AuditLog::create($entry);
        } catch (Throwable $exception) {
            Log::error('Audit log write failed', $entry + ['error' => $exception->getMessage()]);

            return null;
        }
    }

    private function clean(array $metadata): array
    {
        $out = [];

        foreach ($metadata as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SECRET_KEYS, true)) {
                continue;
            }

            $out[$key] = match (true) {
                is_array($value) => $this->clean($value),
                $value instanceof \BackedEnum => $value->value,
                $value instanceof \DateTimeInterface => $value->format(DATE_ATOM),
                is_object($value) && method_exists($value, '__toString') => (string) $value,
                is_object($value) => $value::class,
                default => $value,
            };
        }

        return $out;
    }
}
