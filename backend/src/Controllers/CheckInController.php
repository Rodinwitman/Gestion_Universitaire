<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Middleware\Auth;
use App\Models\Ticket;

final class CheckInController
{
    private const MESSAGES = [
        'valid' => 'Billet valide : entrée autorisée.',
        'already_used' => 'Billet déjà utilisé : entrée refusée.',
        'wrong_event' => 'Ce billet est pour un autre événement.',
        'invalid' => 'QR code invalide.',
    ];

    private const HTTP_CODES = [
        'valid' => 200,
        'already_used' => 409,
        'wrong_event' => 409,
        'invalid' => 404,
    ];

    public static function scan(array $params): void
    {
        Auth::admin();

        $data = Request::json();

        $token = strtolower(trim((string) ($data['token'] ?? '')));

        $rawEventId = $data['event_id'] ?? null;
        $eventId = (is_int($rawEventId) || (is_string($rawEventId) && ctype_digit($rawEventId)))
            ? (int) $rawEventId
            : 0;

        if ($eventId < 1) {
            Response::json([
                'error' => 'Données invalides',
                'fields' => ['event_id' => "L'événement contrôlé est obligatoire."],
            ], 422);
        }

        // Un jeton valide fait exactement 64 caractères hexadécimaux : inutile d'interroger la base sinon
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            Response::json([
                'status' => 'invalid',
                'message' => self::MESSAGES['invalid'],
            ], self::HTTP_CODES['invalid']);
        }

        $result = Ticket::validate($token, $eventId);
        $status = $result['status'];

        Response::json(
            ['status' => $status, 'message' => self::MESSAGES[$status]] + ($result['details'] ?? []),
            self::HTTP_CODES[$status]
        );
    }
}
