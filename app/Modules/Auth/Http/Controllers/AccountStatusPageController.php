<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AccountStatusPageController extends Controller
{
    public function disabled(): Response
    {
        return Inertia::render('auth/account-disabled');
    }

    public function pending(): Response
    {
        return Inertia::render('auth/account-pending');
    }

    public function accessDenied(): Response
    {
        return Inertia::render('auth/access-denied');
    }
}
