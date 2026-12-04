<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'attention' => ['nullable', 'boolean'],
            'stuck' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $payments = Payment::query()
            ->with(['order:id,code', 'payer:id,name', 'payee:id,name'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($request->boolean('attention'), fn ($query) => $query->where('requires_attention', true))
            ->when($request->boolean('stuck'), fn ($query) => $query->where('status', PaymentStatus::Pending)->where('created_at', '<=', now()->subHour()))
            ->when($filters['search'] ?? null, function ($query, $term) {
                $query->where(fn ($conditions) => $conditions->where('transaction_reference', $term)
                    ->orWhere('provider_reference', $term)
                    ->orWhere('payer_msisdn', $term)
                    ->orWhereHas('order', fn ($orderQuery) => $orderQuery->where('code', $term)));
            })
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Payment $payment) => [
                'id' => $payment->id,
                'created_at' => $payment->created_at->toIso8601String(),
                'order' => $payment->order?->only('id', 'code'),
                'payer' => $payment->payer?->name,
                'payee' => $payment->payee?->name,
                'amount' => (string) $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status->value,
                'provider' => $payment->provider->value,
                'requires_attention' => $payment->requires_attention,
            ]);

        return Inertia::render('Admin/Transactions/Index', [
            'payments' => $payments,
            'filters' => $filters + ['attention' => $request->boolean('attention'), 'stuck' => $request->boolean('stuck')],
            'statuses' => array_map(fn ($status) => $status->value, PaymentStatus::cases()),
        ]);
    }

    public function show(Payment $payment): Response
    {
        $payment->load(['order:id,code,status,total_amount', 'payer:id,name', 'payee:id,name', 'events']);

        return Inertia::render('Admin/Transactions/Show', [
            'payment' => [
                'id' => $payment->id,
                'status' => $payment->status->value,
                'amount' => (string) $payment->amount,
                'currency' => $payment->currency,
                'provider' => $payment->provider->value,
                'transaction_reference' => $payment->transaction_reference,
                'provider_reference' => $payment->provider_reference,
                'payer' => $payment->payer?->only('id', 'name'),
                'payee' => $payment->payee?->only('id', 'name'),
                'payer_msisdn' => $payment->payer_msisdn,
                'failure_reason' => $payment->failure_reason,
                'requires_attention' => $payment->requires_attention,
                'attention_reason' => $payment->attention_reason,
                'check_attempts' => $payment->check_attempts,
                'last_checked_at' => $payment->last_checked_at?->toIso8601String(),
                'verified_at' => $payment->verified_at?->toIso8601String(),
                'created_at' => $payment->created_at->toIso8601String(),
                'order' => $payment->order ? [
                    'id' => $payment->order->id,
                    'code' => $payment->order->code,
                    'status' => $payment->order->status->value,
                    'total_amount' => (string) $payment->order->total_amount,
                ] : null,
                'events' => $payment->events->map(fn ($event) => [
                    'id' => $event->id,
                    'type' => $event->type->value,
                    'http_status' => $event->http_status,
                    'payload' => $event->payload,
                    'created_at' => $event->created_at->toIso8601String(),
                ]),
            ],
            'can_recheck' => $payment->status === PaymentStatus::Pending && $payment->provider === PaymentProvider::MtnMomo,
            'can_settle' => $payment->status === PaymentStatus::Pending && $payment->provider === PaymentProvider::Manual,
        ]);
    }

    /** Ask MTN now. Uses the same verification as callbacks and the scheduled job. */
    public function recheck(Payment $payment, PaymentService $payments): RedirectResponse
    {
        Gate::authorize('recheck', $payment);

        $payments->verify($payment);

        return back()->with('success', 'Checked with MTN. Status: '.$payment->fresh()->status->value.'.');
    }

    /** Clear the attention flag once an admin has dealt with it (e.g. refunded outside the platform). */
    public function acknowledge(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:255']]);

        $payment->forceFill([
            'requires_attention' => false,
            'attention_reason' => trim(($payment->attention_reason ? $payment->attention_reason.' | ' : '').'Resolved by '.$request->user()->name.': '.$data['note']),
        ])->save();

        return back()->with('success', 'Marked as handled.');
    }
}
