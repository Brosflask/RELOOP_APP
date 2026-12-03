<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use Inertia\Inertia;
use Inertia\Response;

// Developer 1: public landing page.
class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            'canLogin' => true,
            'canRegister' => true,
            'roles' => collect(RoleName::selfAssignable())
                ->map(fn (RoleName $role) => ['value' => $role->value, 'label' => $role->label()])
                ->values(),
        ]);
    }
}
