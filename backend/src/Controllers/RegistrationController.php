<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Middleware\Auth;
use App\Models\Registration;
use App\Services\NotificationService;
use App\Services\QrCodeService;
use Throwable;

final class RegistrationController
{
    public static function store(array $params): void
    {
        $user = Auth::user();

        if ($user['role'] !== 'student') {
            Response::json(['error' => 'Seuls les étudiants peuvent s\'inscrire à un événement'], 403);
        }

        $eventId = $params['id'] ?? '';
        if (!ctype_digit($eventId)) {
            Response::json(['error' => 'Événement introuvable'], 404);
        }

        $result = Registration::register(
            (int) $user['id'],
            (int) $eventId,
            QrCodeService::generateToken()
        );

        switch ($result['status']) {
            case 'not_found':
                Response::json(['error' => 'Événement introuvable'], 404);
            case 'already':
                Response::json(['error' => 'Vous êtes déjà inscrit à cet événement'], 409);
            case 'full':
                Response::json(['error' => 'Événement complet'], 409);
        }

        $registration = Registration::find($result['id']);

        // Un échec d'envoi d'e-mail ne doit pas annuler l'inscription
        try {
            NotificationService::registrationConfirmed($user['name'], $user['email'], $registration);
        } catch (Throwable $e) {
            error_log('Échec de l\'e-mail de confirmation : ' . $e->getMessage());
        }

        Response::json(['registration' => self::format($registration)], 201);
    }

    public static function mine(array $params): void
    {
        $user = Auth::user();

        $registrations = array_map(
            static fn (array $row): array => self::format($row),
            Registration::forUser((int) $user['id'])
        );

        Response::json(['registrations' => $registrations]);
    }

    /** Met en forme une inscription ; le QR est fourni en image, le jeton brut n'est pas renvoyé. */
    private static function format(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'event' => [
                'id' => (int) $row['event_id'],
                'title' => $row['title'],
                'event_date' => $row['event_date'],
                'location' => $row['location'],
            ],
            'checked_in' => $row['checked_in_at'] !== null,
            'checked_in_at' => $row['checked_in_at'],
            'created_at' => $row['created_at'],
            'qr_code' => QrCodeService::dataUri($row['qr_token']),
        ];
    }
}

