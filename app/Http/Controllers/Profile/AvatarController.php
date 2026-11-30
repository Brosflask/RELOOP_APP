<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Services\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Developer 1. Upload or remove your own profile picture. */
class AvatarController extends Controller
{
    public function __construct(private AvatarService $avatars) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], ['avatar.max' => 'The picture must be smaller than 10 MB.']);

        $this->avatars->set($request->user(), $request->file('avatar'));

        return back()->with('success', 'Profile picture updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->avatars->remove($request->user());

        return back()->with('success', 'Profile picture removed.');
    }
}
