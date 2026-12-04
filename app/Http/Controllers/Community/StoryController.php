<?php

namespace App\Http\Controllers\Community;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\RoleName;
use App\Enums\StoryBackground;
use App\Enums\StoryFont;
use App\Enums\StoryReactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Community\StoreStoryRequest;
use App\Models\Listing;
use App\Models\Story;
use App\Models\StoryReaction;
use App\Models\StoryView;
use App\Models\User;
use App\Services\Community\StoryPresenter;
use App\Services\Community\StoryService;
use App\Services\Marketplace\ListingPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

// Developer 1: share, view, react to and delete stories.
class StoryController extends Controller
{
    public function __construct(private readonly StoryService $stories) {}

    /** The composer: text on a colour card, or a photo. */
    public function create(Request $request): Response
    {
        $products = Listing::where('seller_id', $request->user()->id)
            ->ofType(ListingType::FinishedProduct)
            ->where('status', ListingStatus::Active->value)
            ->with(['images', 'productDetail'])
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Listing $listing) => ListingPresenter::card($listing))
            ->values();

        return Inertia::render('Stories/Create', [
            'backgrounds' => StoryBackground::options(),
            'default_background' => StoryBackground::DEFAULT->value,
            'fonts' => StoryFont::options(),
            'products' => $products,
            'limits' => ['body' => 250, 'caption' => 200],
        ]);
    }

    public function store(StoreStoryRequest $request): RedirectResponse
    {
        $this->stories->share($request->user(), $request->safe()->except('photo'), $request->file('photo'));

        return to_route('community.index')->with('success', 'Your story is up for 24 hours.');
    }

    /** Full-screen viewer for one person's live stories. */
    public function show(Request $request, User $author): Response|RedirectResponse
    {
        $viewer = $request->user();
        abort_if($author->isSuspended() && ! $viewer->hasRole(RoleName::Admin), 404);

        $stories = Story::live()
            ->where('user_id', $author->id)
            ->with(['listing.images', 'listing.productDetail', 'reactions'])
            ->withCount('views')
            ->orderBy('id')
            ->get();

        if ($stories->isEmpty()) {
            return to_route('community.index')->with('error', 'Those stories have expired.');
        }

        $seenIds = StoryView::where('user_id', $viewer->id)->whereIn('story_id', $stories->pluck('id'))->pluck('story_id')->flip();
        $myReactions = StoryReaction::where('user_id', $viewer->id)->whereIn('story_id', $stories->pluck('id'))
            ->get()->mapWithKeys(fn (StoryReaction $reaction) => [$reaction->story_id => $reaction->reaction->value]);

        $presented = $stories->map(fn (Story $story) => StoryPresenter::story($story, $viewer, $seenIds, $myReactions))->values();
        $firstUnseen = $presented->search(fn (array $story) => ! $story['seen']);

        // Where to go after the last story (and before the first): neighbours in the strip.
        $order = collect(StoryPresenter::strip($viewer))->pluck('author.id')->values();
        $position = $order->search($author->id);

        return Inertia::render('Stories/Show', [
            'author' => StoryPresenter::author($author),
            'stories' => $presented,
            'start_index' => $firstUnseen === false ? 0 : $firstUnseen,
            'previous_author_id' => $position !== false && $position > 0 ? $order[$position - 1] : null,
            'next_author_id' => $position !== false ? ($order[$position + 1] ?? null) : null,
            'reactions' => StoryReactionType::options(),
            'can_moderate' => $viewer->hasRole(RoleName::Admin),
        ]);
    }

    /** Called by the viewer when a story is shown. */
    public function seen(Request $request, Story $story): \Illuminate\Http\Response
    {
        abort_unless($story->isLive(), 404);
        $this->stories->markSeen($story, $request->user());

        return response()->noContent();
    }

    public function react(Request $request, Story $story): RedirectResponse
    {
        $data = $request->validate(['reaction' => ['required', Rule::enum(StoryReactionType::class)]]);
        $this->stories->react($story, $request->user(), StoryReactionType::from($data['reaction']));

        return back();
    }

    public function destroy(Request $request, Story $story): RedirectResponse
    {
        $this->stories->remove($story, $request->user());

        return to_route('community.index')->with('success', $story->user_id === $request->user()->id ? 'Story deleted.' : 'Story removed.');
    }
}
