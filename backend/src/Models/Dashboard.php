<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Dashboard
{
    /** Chaque événement avec son nombre d'inscrits et d'entrées validées. */
    public static function adminEvents(): array
    {
        $rows = Database::connection()->query(
            'SELECT e.id, e.title, e.event_date, e.location, e.capacity, '
            . 'COUNT(r.id) AS registered_count, '
            . 'COUNT(r.checked_in_at) AS checked_in_count '
            . 'FROM events e '
            . 'LEFT JOIN registrations r ON r.event_id = e.id '
            . 'GROUP BY e.id, e.title, e.event_date, e.location, e.capacity '
            . 'ORDER BY e.event_date ASC, e.id ASC'
        )->fetchAll();

        return array_map(static function (array $row): array {
            $capacity = (int) $row['capacity'];
            $registered = (int) $row['registered_count'];

            return [
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'event_date' => $row['event_date'],
                'location' => $row['location'],
                'capacity' => $capacity,
                'registered_count' => $registered,
                'checked_in_count' => (int) $row['checked_in_count'],
                'places_left' => max(0, $capacity - $registered),
            ];
        }, $rows);
    }
}

