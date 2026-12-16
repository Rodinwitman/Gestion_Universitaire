<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class LoginAttempt
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MINUTES = 15;

    /** Trop d'échecs récents pour ce couple e-mail + adresse IP ? */
    public static function tooMany(string $email, string $ip): bool
    {
        $stmt = Database::connection()->prepare(sprintf(
            'SELECT COUNT(*) FROM login_attempts '
            . 'WHERE email = :email AND ip = :ip AND attempted_at > (NOW() - INTERVAL %d MINUTE)',
            self::WINDOW_MINUTES
        ));
        $stmt->execute(['email' => $email, 'ip' => $ip]);

        return (int) $stmt->fetchColumn() >= self::MAX_ATTEMPTS;
    }

    /** Enregistre un échec, et efface au passage les très anciennes entrées. */
    public static function record(string $email, string $ip): void
    {
        $pdo = Database::connection();

        $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (:email, :ip)')
            ->execute(['email' => $email, 'ip' => $ip]);

        $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    }

    /** Après une connexion réussie, on repart de zéro. */
    public static function clear(string $email, string $ip): void
    {
        Database::connection()
            ->prepare('DELETE FROM login_attempts WHERE email = :email AND ip = :ip')
            ->execute(['email' => $email, 'ip' => $ip]);
    }
}

