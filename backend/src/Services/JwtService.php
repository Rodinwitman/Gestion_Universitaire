<?php

declare(strict_types=1);

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

final class JwtService
{
    /** Crée un jeton signé pour l'utilisateur donné. */
    public static function issue(int $userId): string
    {
        $now = time();

        $payload = [
            'iat' => $now,
            'exp' => $now + (int) $_ENV['JWT_TTL'],
            'sub' => (string) $userId,
        ];

        return JWT::encode($payload, self::secret(), 'HS256');
    }

    /** Vérifie un jeton (signature + expiration) et renvoie l'id utilisateur, ou null. */
    public static function userIdFrom(string $token): ?int
    {
        // Lue en dehors du try : une clé invalide doit provoquer une erreur 500, pas un simple refus de jeton
        $secret = self::secret();

        try {
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            return (int) $decoded->sub;
        } catch (Throwable) {
            return null;
        }
    }

    /** Refuse de fonctionner avec une clé absente, trop courte ou égale à l'exemple du dépôt. */
    private static function secret(): string
    {
        $secret = (string) ($_ENV['JWT_SECRET'] ?? '');

        if (strlen($secret) < 32 || $secret === 'changez_moi_par_une_cle_aleatoire') {
            throw new RuntimeException(
                "JWT_SECRET est absente, trop courte (32 caractères minimum) ou égale à la valeur d'exemple."
            );
        }

        return $secret;
    }
}

