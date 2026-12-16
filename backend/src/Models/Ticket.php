<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Ticket
{
    /**
     * Valide un billet pour un événement donné.
     * Renvoie ['status' => 'valid'|'already_used'|'wrong_event'|'invalid', 'details' => ?array].
     */
    public static function validate(string $token, int $eventId): array
    {
        $pdo = Database::connection();

        // Une seule requête : elle ne modifie la ligne que si le billet est bon ET encore inutilisé
        $stmt = $pdo->prepare(
            'UPDATE registrations SET checked_in_at = NOW() '
            . 'WHERE qr_token = :token AND event_id = :event_id AND checked_in_at IS NULL'
        );
        $stmt->execute(['token' => $token, 'event_id' => $eventId]);
        $justValidated = $stmt->rowCount() === 1;

        // On relit le billet pour expliquer le résultat à l'organisateur
        $stmt = $pdo->prepare(
            'SELECT r.event_id, r.checked_in_at, u.name AS student_name, '
            . 'e.title, e.event_date, e.location '
            . 'FROM registrations r '
            . 'JOIN users u ON u.id = r.user_id '
            . 'JOIN events e ON e.id = r.event_id '
            . 'WHERE r.qr_token = :token'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();

        if ($row === false) {
            return ['status' => 'invalid', 'details' => null];
        }

        $details = [
            'student_name' => $row['student_name'],
            'event_title' => $row['title'],
            'event_date' => $row['event_date'],
            'location' => $row['location'],
            'checked_in_at' => $row['checked_in_at'],
        ];

        if ($justValidated) {
            return ['status' => 'valid', 'details' => $details];
        }

        if ((int) $row['event_id'] !== $eventId) {
            return ['status' => 'wrong_event', 'details' => $details];
        }

        return ['status' => 'already_used', 'details' => $details];
    }
}

