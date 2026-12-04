<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileDetailsRequest;
use Illuminate\Http\RedirectResponse;

/** Developer 1. Saves location and business details (the profiles table). */
class ProfileDetailsController extends Controller
{
    public function __invoke(ProfileDetailsRequest $request): RedirectResponse
    {
        $request->user()->profile()->updateOrCreate([], $request->validated());

        return back()->with('success', 'Details saved.');
    }
}
