<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class NotificationService
{
    /** @param array{title: string, event_date: string, location: string} $event */
    public static function registrationConfirmed(string $name, string $email, array $event): void
    {
        $body = "Bonjour {$name},\n\n"
            . "Votre inscription est confirmée.\n\n"
            . self::eventBlock($event)
            . "\nVotre QR code d'entrée est disponible dans l'application, rubrique « Mes inscriptions ». "
            . "Présentez-le à l'entrée de l'événement.\n";

        MailService::send($email, $name, "Confirmation d'inscription : {$event['title']}", $body);
    }

    /** @param array{title: string, event_date: string, location: string} $event */
    public static function eventReminder(string $name, string $email, array $event): void
    {
        $body = "Bonjour {$name},\n\n"
            . "Rappel : un événement auquel vous êtes inscrit(e) approche.\n\n"
            . self::eventBlock($event)
            . "\nN'oubliez pas de présenter votre QR code à l'entrée.\n";

        MailService::send($email, $name, "Rappel : {$event['title']}", $body);
    }

    private static function eventBlock(array $event): string
    {
        return "Événement : {$event['title']}\n"
            . 'Date : ' . self::formatDate($event['event_date']) . "\n"
            . "Lieu : {$event['location']}\n";
    }

    private static function formatDate(string $date): string
    {
        $parsed = new DateTimeImmutable($date);

        return $parsed->format('d/m/Y') . ' à ' . $parsed->format('H:i');
    }
}

