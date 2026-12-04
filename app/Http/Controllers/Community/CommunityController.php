<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Cheer;
use App\Services\Community\CommunityFeed;
use App\Services\Community\StoryPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Developer 1: the community feed and cheers.
class CommunityController extends Controller
{
    public function __construct(private CommunityFeed $feed) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Community/Index', [
            'posts' => $this->feed->latest($request->user()),
            'stories' => StoryPresenter::strip($request->user()),
        ]);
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
