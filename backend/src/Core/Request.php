<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /** Lit le corps de la requête (JSON) et le renvoie sous forme de tableau. */
    public static function json(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || $raw === '') {
            return [];
        }

        $data = json_decode($raw, true);

        if (!is_array($data)) {
            Response::json(['error' => 'Corps de requête JSON invalide'], 400);
        }

        return $data;
    }

    /** Extrait le jeton de l'en-tête "Authorization: Bearer <jeton>". */
    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
