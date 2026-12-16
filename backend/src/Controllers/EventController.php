<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Middleware\Auth;
use App\Models\Event;
use DateTimeImmutable;

final class EventController
{
    public static function index(array $params): void
    {
        Auth::user();

        Response::json(['events' => Event::all()]);
    }

    public static function show(array $params): void
    {
        Auth::user();

        $event = Event::find(self::idFrom($params));

        if ($event === null) {
            Response::json(['error' => 'Événement introuvable'], 404);
        }

        Response::json(['event' => $event]);
    }

    public static function store(array $params): void
    {
        Auth::admin();

        $data = self::validated(Request::json());
        $id = Event::create($data);

        Response::json(['event' => Event::find($id)], 201);
    }

    public static function update(array $params): void
    {
        Auth::admin();

        $id = self::idFrom($params);
        $existing = Event::find($id);

        if ($existing === null) {
            Response::json(['error' => 'Événement introuvable'], 404);
        }

        $data = self::validated(Request::json());

        // On ne peut pas descendre sous le nombre d'inscrits actuel
        if ($data['capacity'] < $existing['registered_count']) {
            Response::json([
                'error' => 'Données invalides',
                'fields' => [
                    'capacity' => "La capacité ne peut pas être inférieure au nombre d'inscrits ({$existing['registered_count']}).",
                ],
            ], 422);
        }

        Event::update($id, $data);

        Response::json(['event' => Event::find($id)]);
    }

    public static function destroy(array $params): void
    {
        Auth::admin();

        $id = self::idFrom($params);

        if (Event::find($id) === null) {
            Response::json(['error' => 'Événement introuvable'], 404);
        }

        Event::delete($id);

        Response::json(['message' => 'Événement supprimé']);
    }

    /** Lit l'id dans l'URL ; un id non numérique est traité comme introuvable. */
    private static function idFrom(array $params): int
    {
        $id = $params['id'] ?? '';

        if (!ctype_digit($id)) {
            Response::json(['error' => 'Événement introuvable'], 404);
        }

        return (int) $id;
    }

    /** Valide les 5 champs du cahier des charges ; répond 422 en cas d'erreur. */
    private static function validated(array $data): array
    {
        $errors = [];

        $title = trim((string) ($data['title'] ?? ''));
        $location = trim((string) ($data['location'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $date = self::parseDate((string) ($data['event_date'] ?? ''));

        $rawCapacity = $data['capacity'] ?? null;
        $capacity = (is_int($rawCapacity) || (is_string($rawCapacity) && ctype_digit($rawCapacity)))
            ? (int) $rawCapacity
            : 0;

        if ($title === '' || mb_strlen($title) > 200) {
            $errors['title'] = 'Le titre est obligatoire (200 caractères maximum).';
        }
        if ($date === null) {
            $errors['event_date'] = 'Date invalide (format attendu : AAAA-MM-JJ HH:MM).';
        }
        if ($location === '' || mb_strlen($location) > 200) {
            $errors['location'] = 'Le lieu est obligatoire (200 caractères maximum).';
        }
        if ($description === '') {
            $errors['description'] = 'La description est obligatoire.';
        }
        if ($capacity < 1 || $capacity > 100000) {
            $errors['capacity'] = 'Le nombre de places doit être un entier entre 1 et 100000.';
        }

        if ($errors !== []) {
            Response::json(['error' => 'Données invalides', 'fields' => $errors], 422);
        }

        return [
            'title' => $title,
            'event_date' => $date,
            'location' => $location,
            'description' => $description,
            'capacity' => $capacity,
        ];
    }

    /** Accepte "2026-12-20T09:00" (champ HTML datetime-local) ou "2026-12-20 09:00". */
    private static function parseDate(string $value): ?string
    {
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, trim($value));
            $errors = DateTimeImmutable::getLastErrors();

            $valid = $date !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));

            if ($valid) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }
}
