<?php

/*
| Developer 4. Order, offer and payment timings, agreed 2026-11-30 as the
| team's working defaults. Change them in .env without touching code.
*/

return [
    // A buyer's or seller's offer expires if not answered within this time.
    'offer_lifetime_hours' => (int) env('ORDERS_OFFER_LIFETIME_HOURS', 72),

    // An order nobody has paid for is cancelled and its stock released.
    'unpaid_cancel_after_hours' => (int) env('ORDERS_UNPAID_CANCEL_AFTER_HOURS', 48),

    // A delivered order completes on its own if the buyer neither confirms nor complains.
    'auto_complete_after_days' => (int) env('ORDERS_AUTO_COMPLETE_AFTER_DAYS', 7),

    // Pending MoMo payments are re-checked with MTN this often (minutes, 1-59).
    'payment_recheck_minutes' => (int) env('PAYMENTS_RECHECK_MINUTES', 15),

    // A payment still pending after this long is flagged for an admin.
    'payment_attention_after_hours' => (int) env('PAYMENTS_ATTENTION_AFTER_HOURS', 24),
];
