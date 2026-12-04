<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CollectionRecordStatus;
use App\Enums\ComplaintStatus;
use App\Enums\OrderStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\CollectionRecord;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Verification;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

// Developer 1: the admin's home. Only what needs the admin today, as counts.
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Home', [
            'todo' => [
                'verifications' => Verification::where('status', VerificationStatus::Pending->value)->count(),
                'complaints' => Complaint::whereIn('status', [ComplaintStatus::Open, ComplaintStatus::UnderReview])->count(),
                'disputes' => Order::where('status', OrderStatus::Disputed->value)->count(),
                'payments' => Payment::where('requires_attention', true)->count(),
            ],
            'stats' => [
                'users' => User::count(),
                'kg_recycled' => Money::quantity((float) CollectionRecord::where('status', CollectionRecordStatus::Confirmed->value)->sum('actual_weight_kg')),
            ],
        ]);
    }
}
