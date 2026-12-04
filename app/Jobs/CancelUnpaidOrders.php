<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Hourly. Cancels orders left unpaid for config('orders.unpaid_cancel_after_hours')
 * (48 by default) and releases their
 * stock. Orders with a payment still pending at MTN are left alone.
 */
class CancelUnpaidOrders implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(OrderService $orders): void
    {
        $hours = (int) config('orders.unpaid_cancel_after_hours', 48);

        Order::query()
            ->where('status', OrderStatus::AwaitingPayment)
            ->where('created_at', '<=', now()->subHours($hours))
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', PaymentStatus::Pending))
            ->chunkById(100, function ($batch) use ($orders, $hours) {
                foreach ($batch as $order) {
                    try {
                        $orders->transition($order, OrderStatus::Cancelled, null, 'Not paid within '.$hours.' hours', [
                            'cancellation_reason' => 'Payment window expired',
                        ]);
                    } catch (BusinessRuleException) {
                        // Status changed meanwhile (e.g. just paid). Leave it.
                    }
                }
            });
    }
}
