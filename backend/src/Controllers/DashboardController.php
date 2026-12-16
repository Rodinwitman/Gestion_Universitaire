<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\Auth;
use App\Models\Dashboard;

final class DashboardController
{
    public static function admin(array $params): void
    {
        Auth::admin();

        Response::json(['events' => Dashboard::adminEvents()]);
    }
}
