<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

// Developer 1: /dashboard is a redirect to the dashboard of the active role.
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $role = $request->user()->activeRole();

        if ($role && Route::has($role->dashboardRoute())) {
            return redirect()->route($role->dashboardRoute());
        }

        // No role yet (or that module's routes are not merged yet).
        return Inertia::render('Dashboard', ['activeRole' => $role?->label()])->toResponse($request);
    }
}
