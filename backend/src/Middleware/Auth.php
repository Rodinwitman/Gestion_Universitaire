<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\JwtService;

final class Auth
{
    /** Exige un utilisateur connecté ; renvoie ses données, sinon répond 401. */
    public static function user(): array
    {
        $token = Request::bearerToken();

        if ($token === null) {
            Response::json(['error' => 'Authentification requise'], 401);
        }

        $userId = JwtService::userIdFrom($token);
        $user = $userId === null ? null : User::findById($userId);

        if ($user === null) {
            Response::json(['error' => 'Jeton invalide ou expiré'], 401);
        }

        return $user;
    }

    /** Exige un administrateur connecté, sinon répond 403. */
    public static function admin(): array
    {
        $user = self::user();

        if ($user['role'] !== 'admin') {
            Response::json(['error' => 'Accès réservé aux administrateurs'], 403);
        }

        return $user;
    }
}

