<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Event
{
    // Chaque événement est renvoyé avec son nombre d'inscrits (sous-requête)
    private const SELECT = 'SELECT e.*, '
        . '(SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS registered_count '
        . 'FROM events e';

    /** Tous les événements, du plus proche au plus lointain. */
    public static function all(): array
    {
        $rows = Database::connection()
            ->query(self::SELECT . ' ORDER BY e.event_date ASC, e.id ASC')
            ->fetchAll();

        return array_map(static fn (array $row): array => self::format($row), $rows);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT . ' WHERE e.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : self::format($row);
    }

    /** @param array{title: string, event_date: string, location: string, description: string, capacity: int} $data */
    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO events (title, event_date, location, description, capacity) '
            . 'VALUES (:title, :event_date, :location, :description, :capacity)'
        );
        $stmt->execute($data);

        return (int) Database::connection()->lastInsertId();
    }

    /** @param array{title: string, event_date: string, location: string, description: string, capacity: int} $data */
    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE events SET title = :title, event_date = :event_date, location = :location, '
            . 'description = :description, capacity = :capacity WHERE id = :id'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Met en forme une ligne SQL pour l'API (types corrects + places restantes). */
    private static function format(array $row): array
    {
        $capacity = (int) $row['capacity'];
        $registered = (int) $row['registered_count'];

        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'event_date' => $row['event_date'],
            'location' => $row['location'],
            'description' => $row['description'],
            'capacity' => $capacity,
            'registered_count' => $registered,
            'places_left' => max(0, $capacity - $registered),
        ];
    }
}
