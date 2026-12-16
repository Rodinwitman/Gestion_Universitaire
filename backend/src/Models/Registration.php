<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

final class Registration
{
    private const SELECT = 'SELECT r.id, r.qr_token, r.checked_in_at, r.created_at, '
        . 'e.id AS event_id, e.title, e.event_date, e.location '
        . 'FROM registrations r JOIN events e ON e.id = r.event_id';

    /**
     * Inscrit un utilisateur à un événement, dans une transaction.
     * Renvoie ['status' => 'ok'|'not_found'|'full'|'already', 'id' => ?int].
     */
    public static function register(int $userId, int $eventId, string $token): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            // Verrouille la ligne de l'événement : les inscriptions simultanées passent l'une après l'autre
            $stmt = $pdo->prepare('SELECT capacity FROM events WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $eventId]);
            $event = $stmt->fetch();

            if ($event === false) {
                $pdo->rollBack();
                return ['status' => 'not_found', 'id' => null];
            }

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = :event_id');
            $stmt->execute(['event_id' => $eventId]);
            $registered = (int) $stmt->fetchColumn();

            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM registrations WHERE event_id = :event_id AND user_id = :user_id'
            );
            $stmt->execute(['event_id' => $eventId, 'user_id' => $userId]);

            if ((int) $stmt->fetchColumn() > 0) {
                $pdo->rollBack();
                return ['status' => 'already', 'id' => null];
            }

            if ($registered >= (int) $event['capacity']) {
                $pdo->rollBack();
                return ['status' => 'full', 'id' => null];
            }

            $stmt = $pdo->prepare(
                'INSERT INTO registrations (user_id, event_id, qr_token) VALUES (:user_id, :event_id, :token)'
            );
            $stmt->execute(['user_id' => $userId, 'event_id' => $eventId, 'token' => $token]);
            $id = (int) $pdo->lastInsertId();

            $pdo->commit();

            return ['status' => 'ok', 'id' => $id];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT . ' WHERE r.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Inscriptions d'un utilisateur, de l'événement le plus proche au plus lointain. */
    public static function forUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            self::SELECT . ' WHERE r.user_id = :user_id ORDER BY e.event_date ASC, r.id ASC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }
}
