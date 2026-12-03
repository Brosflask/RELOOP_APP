<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use Illuminate\Support\Facades\Log;

/**
 * Bridges Developer 4's events into the shared audit log (App\Services\AuditService).
 * Order history and payment_events already keep a full trail in Dev 4's
 * tables; this adds the platform-wide entry admins see on the audit log page.
 */
class RecordAuditTrail
{
    public function handleOrderStatusChanged(OrderStatusChanged $event): void
    {
        $this->record($event->by?->id, 'order.'.$event->to->value, $event->order, ['from' => $event->from?->value, 'to' => $event->to->value]);
    }

    public function handlePaymentSucceeded(PaymentSucceeded $event): void
    {
        $this->record(null, 'payment.successful', $event->payment, [
            'amount' => (string) $event->payment->amount, 'provider_reference' => $event->payment->provider_reference,
        ]);
    }

    public function handlePaymentFailed(PaymentFailed $event): void
    {
        $this->record(null, 'payment.failed', $event->payment, ['reason' => $event->payment->failure_reason]);
    }

    private function record(?int $userId, string $action, object $subject, array $metadata): void
    {
        $service = 'App\\Services\\AuditService';

        if (class_exists($service) && method_exists($service, 'record')) {
            app($service)->record($userId, $action, $subject, $metadata);

            return;
        }

        Log::info('audit', ['user_id' => $userId, 'action' => $action, 'subject' => $subject::class.'#'.$subject->getKey(), 'metadata' => $metadata]);
    }
}
