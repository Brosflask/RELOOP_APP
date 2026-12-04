<?php

use App\Http\Controllers\Community\CommunityController;
use App\Http\Controllers\Community\StoryController;
use App\Http\Controllers\Community\JourneyController;
use App\Http\Controllers\Community\PersonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Profile\AvatarController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Profile\ProfileDetailsController;
use App\Http\Controllers\Profile\ProfileRoleController;
use App\Http\Controllers\Profile\RoleSwitchController;
use App\Http\Controllers\Profile\VerificationController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

/*
| Developer 1: home, dashboard redirect, profile and role switching.
| Every module keeps its own route file, required at the bottom.
*/

Route::get('/', WelcomeController::class)->name('home');

// Public: a maker's or recycler's page, and a product's journey told as stories.
Route::get('/people/{user}', PersonController::class)->name('people.show');
Route::get('/trace/listings/{listing}/journey', JourneyController::class)->name('trace.journey');

Route::middleware('auth')->group(function () {
    // Sends each user to the dashboard of the role they are using now.
    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard');

    Route::post('/roles/switch', RoleSwitchController::class)->name('roles.switch');

    Route::get('/community', [CommunityController::class, 'index'])->middleware('verified')->name('community.index');
    Route::post('/community/cheers', [CommunityController::class, 'cheer'])->middleware(['verified', 'throttle:60,1'])->name('community.cheer');
    Route::post('/community/posts', [CommunityController::class, 'store'])->middleware(['verified', 'throttle:10,1'])->name('community.posts.store');
    Route::delete('/community/posts/{post}', [CommunityController::class, 'destroy'])->middleware(['verified', 'throttle:30,1'])->name('community.posts.destroy');
    Route::post('/community/activity', [CommunityController::class, 'decide'])->middleware(['verified', 'throttle:60,1'])->name('community.activity.decide');
    Route::patch('/profile/sharing', [CommunityController::class, 'updateSharing'])->name('profile.sharing.update');

    // Stories: text on a colour card or a photo, live for 24 hours.
    Route::middleware('verified')->group(function () {
        Route::get('/stories/create', [StoryController::class, 'create'])->name('stories.create');
        Route::post('/stories', [StoryController::class, 'store'])->middleware('throttle:10,1')->name('stories.store');
        Route::get('/stories/{author}', [StoryController::class, 'show'])->whereNumber('author')->name('stories.show');
        Route::post('/stories/{story}/seen', [StoryController::class, 'seen'])->middleware('throttle:240,1')->name('stories.seen');
        Route::post('/stories/{story}/reactions', [StoryController::class, 'react'])->middleware('throttle:60,1')->name('stories.react');
        Route::delete('/stories/{story}', [StoryController::class, 'destroy'])->middleware('throttle:30,1')->name('stories.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/roles', [ProfileRoleController::class, 'store'])->name('profile.roles.store');
    Route::patch('/profile/details', ProfileDetailsController::class)->name('profile.details.update');
    Route::post('/profile/avatar', [AvatarController::class, 'store'])->middleware('throttle:10,1')->name('profile.avatar.store');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::post('/profile/verifications', [VerificationController::class, 'store'])->middleware('throttle:10,1')->name('profile.verifications.store');
    Route::get('/profile/verifications/{verification}/document', [VerificationController::class, 'document'])->name('profile.verifications.document');
});

require __DIR__.'/auth.php';
require __DIR__.'/collection.php';     // Developer 2
require __DIR__.'/traceability.php';   // Developer 2
require __DIR__.'/recycling.php';      // Developer 3
require __DIR__.'/marketplace.php';    // Developer 3
require __DIR__.'/orders.php';         // Developer 4
require __DIR__.'/payments.php';       // Developer 4
require __DIR__.'/admin.php';          // Developer 1 + Developer 4 sections
