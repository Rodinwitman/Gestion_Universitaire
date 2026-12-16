<?php

declare(strict_types=1);

use App\Core\Database;
use App\Services\NotificationService;
use Dotenv\Dotenv;

// Script à lancer uniquement en ligne de commande (plus tard par cron)
if (PHP_SAPI !== 'cli') {
    exit("Ce script s'utilise uniquement en ligne de commande.\n");
}

require __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->load();

// Délai en heures : argument optionnel (utile pour tester), sinon REMINDER_HOURS du fichier .env
$hours = isset($argv[1]) ? (int) $argv[1] : (int) ($_ENV['REMINDER_HOURS'] ?? 24);
$hours = max(1, $hours);

$pdo = Database::connection();

// $hours est un entier contrôlé : il peut être placé directement dans la requête
$rows = $pdo->query(
    'SELECT r.id, u.name AS user_name, u.email, e.title, e.event_date, e.location '
    . 'FROM registrations r '
    . 'JOIN users u ON u.id = r.user_id '
    . 'JOIN events e ON e.id = r.event_id '
    . 'WHERE r.reminder_sent_at IS NULL '
    . 'AND e.event_date > NOW() '
    . "AND e.event_date <= DATE_ADD(NOW(), INTERVAL {$hours} HOUR)"
)->fetchAll();

$claim = $pdo->prepare('UPDATE registrations SET reminder_sent_at = NOW() WHERE id = :id AND reminder_sent_at IS NULL');
$release = $pdo->prepare('UPDATE registrations SET reminder_sent_at = NULL WHERE id = :id');

$sent = 0;
$failed = 0;

foreach ($rows as $row) {
    // On "réserve" le rappel : si une autre exécution l'a déjà pris, on passe
    $claim->execute(['id' => $row['id']]);
    if ($claim->rowCount() !== 1) {
        continue;
    }

    try {
        NotificationService::eventReminder($row['user_name'], $row['email'], $row);
        $sent++;
    } catch (Throwable $e) {
        // Échec : on libère la réservation pour réessayer au prochain passage
        $release->execute(['id' => $row['id']]);
        $failed++;
        fwrite(STDERR, "Échec du rappel pour l'inscription {$row['id']} : {$e->getMessage()}\n");
    }
}

echo "Rappels envoyés : {$sent}, échecs : {$failed}\n";

