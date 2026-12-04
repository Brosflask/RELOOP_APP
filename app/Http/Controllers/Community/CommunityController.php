<?php

namespace App\Http\Controllers\Community;

use App\Enums\ActivitySharing;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Community\StoreCommunityPostRequest;
use App\Models\Cheer;
use App\Models\CommunityPost;
use App\Models\Listing;
use App\Services\Community\CommunityFeed;
use App\Services\Community\CommunityPostService;
use App\Services\Community\StoryPresenter;
use App\Services\Marketplace\ListingPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Developer 1: the community feed, posts people write, cheers and activity consent.
class CommunityController extends Controller
{
    public function __construct(private CommunityFeed $feed, private CommunityPostService $posts) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Community/Index', [
            'posts' => $this->feed->latest($user),
            'pending' => $this->feed->pendingFor($user),
            'stories' => StoryPresenter::strip($user),
            'sharing' => ($user->activity_sharing ?? ActivitySharing::DEFAULT)->value,
            'products' => Listing::where('seller_id', $user->id)
                ->ofType(ListingType::FinishedProduct)
                ->where('status', ListingStatus::Active->value)
                ->with(['images', 'productDetail'])
                ->latest('id')->limit(20)->get()
                ->map(fn (Listing $listing) => ListingPresenter::card($listing))->values(),
        ]);
    }

    /** Write a post (text, optional photo, optional product tag). */
    public function store(StoreCommunityPostRequest $request): RedirectResponse
    {
        $this->posts->write($request->user(), $request->safe()->except('photo'), $request->file('photo'));

        return back()->with('success', 'Posted to Community.');
    }

    public function destroy(Request $request, CommunityPost $post): RedirectResponse
    {
        $mine = $post->user_id === $request->user()->id;
        $this->posts->remove($post, $request->user());

        return back()->with('success', $mine ? 'Post deleted.' : 'Post removed.');
    }

    /** Share one of your activities, keep it private, or take a shared one back. */
    public function decide(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(CommunityFeed::ACTIVITY)],
            'id' => ['required', 'integer', 'min:1'],
            'share' => ['required', 'boolean'],
        ]);
        $this->posts->decide($request->user(), $data['type'], (int) $data['id'], (bool) $data['share']);

        return back()->with('success', $data['share'] ? 'Shared with the community.' : 'Kept private. Only you can see it.');
    }

    /** Profile setting: post activity automatically, ask each time, or never. */
    public function updateSharing(Request $request): RedirectResponse
    {
        $data = $request->validate(['activity_sharing' => ['required', Rule::enum(ActivitySharing::class)]]);
        $this->posts->setSharing($request->user(), ActivitySharing::from($data['activity_sharing']));

        return back()->with('success', 'Sharing setting saved.');
    }

    /** Cheer a post, or take the cheer back if already given. */
    public function cheer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(CommunityFeed::SUBJECTS)],
            'id' => ['required', 'integer', 'min:1'],
        ]);

        if (! $this->feed->exists($data['type'], (int) $data['id'])) {
            throw ValidationException::withMessages(['id' => 'That post is no longer available.']);
        }

        $attributes = ['user_id' => $request->user()->id, 'subject_type' => $data['type'], 'subject_id' => (int) $data['id']];
        $existing = Cheer::where($attributes)->first();
        $existing ? $existing->delete() : Cheer::firstOrCreate($attributes);

        return back();
    }
}
