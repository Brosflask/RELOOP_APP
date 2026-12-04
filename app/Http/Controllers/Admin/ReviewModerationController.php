<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewModerationController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Reviews/Index', [
            'reviews' => Review::query()
                ->with(['reviewer:id,name', 'reviewee:id,name', 'order:id,code'])
                ->when($request->boolean('low'), fn ($query) => $query->where('rating', '<=', 2))
                ->latest('id')
                ->paginate(30)
                ->withQueryString()
                ->through(fn (Review $review) => [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'is_hidden' => $review->is_hidden,
                    'reviewer' => $review->reviewer->name,
                    'reviewee' => $review->reviewee->name,
                    'order' => $review->order->code,
                    'created_at' => $review->created_at->toIso8601String(),
                ]),
            'filters' => ['low' => $request->boolean('low')],
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['is_hidden' => ['required', 'boolean']]);
        $review->forceFill(['is_hidden' => $data['is_hidden']])->save();

        return back()->with('success', $data['is_hidden'] ? 'Review hidden.' : 'Review shown.');
    }
}
