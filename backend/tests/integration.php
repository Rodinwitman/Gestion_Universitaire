<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\User;
use Dotenv\Dotenv;

// Test d'intégration de l'API. À lancer uniquement en ligne de commande,
// avec le serveur PHP déjà démarré.
if (PHP_SAPI !== 'cli') {
    exit("Ce script s'utilise uniquement en ligne de commande.\n");
}

require __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->load();

define('BASE_URL', rtrim($argv[1] ?? 'http://localhost:8000', '/'));

$passed = 0;
$failed = 0;

// ---------------------------------------------------------------------------
// Outils
// ---------------------------------------------------------------------------

function makeHandle(string $method, string $path, ?array $body, ?string $token): CurlHandle
{
    $headers = ['Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $ch = curl_init(BASE_URL . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    return $ch;
}

/** Envoie une requête et renvoie [code HTTP, données JSON]. */
function request(string $method, string $path, ?array $body = null, ?string $token = null): array
{
    $ch = makeHandle($method, $path, $body, $token);
    $raw = curl_exec($ch);
    $data = json_decode(is_string($raw) ? $raw : '', true);

    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), is_array($data) ? $data : []];
}

/**
 * Envoie plusieurs requêtes en même temps.
 * Chaque requête : [méthode, chemin, corps ou null, jeton ou null].
 */
function parallel(array $requests): array
{
    $multi = curl_multi_init();
    $handles = [];

    foreach ($requests as $i => [$method, $path, $body, $token]) {
        $handles[$i] = makeHandle($method, $path, $body, $token);
        curl_multi_add_handle($multi, $handles[$i]);
    }

    do {
        $status = curl_multi_exec($multi, $running);
        if ($running > 0) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running > 0 && $status === CURLM_OK);

    $results = [];
    foreach ($handles as $i => $ch) {
        $data = json_decode((string) curl_multi_getcontent($ch), true);
        $results[$i] = [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), is_array($data) ? $data : []];
        curl_multi_remove_handle($multi, $ch);
    }
    curl_multi_close($multi);

    return $results;
}

function check(string $label, bool $condition, string $detail = ''): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "  ✔ {$label}\n";
        return;
    }

    $failed++;
    echo "  ✘ {$label}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
}

function info(int $status, array $data): string
{
    return "HTTP {$status} " . substr((string) json_encode($data, JSON_UNESCAPED_UNICODE), 0, 160);
}

function section(string $title): void
{
    echo "\n{$title}\n";
}

function registerUser(string $name, string $email, string $password): array
{
    return request('POST', '/api/register', ['name' => $name, 'email' => $email, 'password' => $password]);
}

function createEvent(string $token, string $title, string $date, int $capacity): array
{
    return request('POST', '/api/events', [
        'title' => $title,
        'event_date' => $date,
        'location' => 'Salle de test',
        'description' => "Événement créé par le test d'intégration.",
        'capacity' => $capacity,
    ], $token);
}

/** Lit le jeton secret d'un billet directement en base (l'API ne le renvoie jamais). */
function tokenFor(PDO $pdo, string $email, int $eventId): string
{
    $stmt = $pdo->prepare(
        'SELECT r.qr_token FROM registrations r JOIN users u ON u.id = r.user_id '
        . 'WHERE u.email = :email AND r.event_id = :event_id'
    );
    $stmt->execute(['email' => $email, 'event_id' => $eventId]);

    return (string) ($stmt->fetchColumn() ?: '');
}

function countRegistrations(PDO $pdo, int $eventId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = :event_id');
    $stmt->execute(['event_id' => $eventId]);

    return (int) $stmt->fetchColumn();
}

function findById(array $events, int $id): ?array
{
    foreach ($events as $event) {
        if ((int) $event['id'] === $id) {
            return $event;
        }
    }

    return null;
}

// ---------------------------------------------------------------------------
// Préparation
// ---------------------------------------------------------------------------

[$status] = request('GET', '/api/health');
if ($status !== 200) {
    fwrite(STDERR, "L'API ne répond pas sur " . BASE_URL . ". Le serveur PHP est-il lancé ?\n");
    exit(2);
}

$pdo = Database::connection();
$runId = (string) time();
$prefix = "test-{$runId}";
$password = 'MotDePasseTest1';

$adminEmail = "{$prefix}-admin@example.test";
$emailA = "{$prefix}-a@example.test";
$emailB = "{$prefix}-b@example.test";
$emailC = "{$prefix}-c@example.test";

$adminToken = '';
$eventIds = [];

echo "Test d'intégration de l'API ({$runId})\n";

try {
    // -----------------------------------------------------------------------
    section('1. Authentification');

    User::create('Admin Test', $adminEmail, password_hash($password, PASSWORD_DEFAULT), 'admin');

    [$status, $data] = request('POST', '/api/login', ['email' => $adminEmail, 'password' => $password]);
    $adminToken = (string) ($data['token'] ?? '');
    check("Connexion de l'administrateur", $status === 200 && $adminToken !== '', info($status, $data));

    [$status, $data] = registerUser('Etudiant A', $emailA, $password);
    $tokenA = (string) ($data['token'] ?? '');
    check(
        'Création de compte étudiant (rôle student, jeton reçu)',
        $status === 201 && ($data['user']['role'] ?? '') === 'student' && $tokenA !== '',
        info($status, $data)
    );

    [$status, $data] = registerUser('Etudiant B', $emailB, $password);
    $tokenB = (string) ($data['token'] ?? '');
    check('Création du compte étudiant B', $status === 201 && $tokenB !== '', info($status, $data));

    [$status, $data] = registerUser('Etudiant C', $emailC, $password);
    $tokenC = (string) ($data['token'] ?? '');
    check('Création du compte étudiant C', $status === 201 && $tokenC !== '', info($status, $data));

    [$status, $data] = registerUser('Etudiant A bis', $emailA, $password);
    check('E-mail déjà utilisé refusé', $status === 409, info($status, $data));

    [$status, $data] = registerUser('Mot de passe court', "{$prefix}-court@example.test", 'court');
    check('Mot de passe trop court refusé', $status === 422, info($status, $data));

    [$status, $data] = registerUser('E-mail invalide', 'pas-un-email', $password);
    check('E-mail invalide refusé', $status === 422, info($status, $data));

    [$status, $data] = request('POST', '/api/login', ['email' => $emailA, 'password' => 'mauvais-mot-de-passe']);
    check('Connexion avec un mauvais mot de passe refusée', $status === 401, info($status, $data));

    [$status, $data] = request('POST', '/api/login', ['email' => $emailA, 'password' => $password]);
    check('Connexion étudiant réussie', $status === 200 && !empty($data['token']), info($status, $data));

    [$status] = request('GET', '/api/me');
    check('Profil sans jeton refusé', $status === 401);

    [$status] = request('GET', '/api/me', null, 'jeton.invalide.xyz');
    check('Profil avec un faux jeton refusé', $status === 401);

    [$status, $data] = request('GET', '/api/me', null, $tokenA);
    check('Profil avec jeton valide', $status === 200 && ($data['user']['email'] ?? '') === $emailA, info($status, $data));

    // -----------------------------------------------------------------------
    section('2. Protection des routes (droits)');

    [$status] = request('GET', '/api/events');
    check('Liste des événements sans jeton refusée', $status === 401);

    [$status] = request('POST', '/api/events', ['title' => 'X'], $tokenA);
    check('Un étudiant ne peut pas créer un événement', $status === 403);

    [$status] = request('PUT', '/api/events/1', ['title' => 'X'], $tokenA);
    check('Un étudiant ne peut pas modifier un événement', $status === 403);

    [$status] = request('DELETE', '/api/events/1', null, $tokenA);
    check('Un étudiant ne peut pas supprimer un événement', $status === 403);

    [$status] = request('GET', '/api/admin/dashboard', null, $tokenA);
    check('Un étudiant ne peut pas lire le dashboard admin', $status === 403);

    [$status] = request('POST', '/api/checkin', ['token' => str_repeat('a', 64), 'event_id' => 1], $tokenA);
    check('Un étudiant ne peut pas scanner de billets', $status === 403);

    // -----------------------------------------------------------------------
    section('3. Gestion des événements');

    [$status, $data] = createEvent($adminToken, "TEST {$runId} Conférence", date('Y-m-d H:i', strtotime('+10 days')), 1);
    $event1 = (int) ($data['event']['id'] ?? 0);
    $eventIds[] = $event1;
    check(
        'Création d\'un événement (1 place)',
        $status === 201 && $event1 > 0 && ($data['event']['places_left'] ?? null) === 1,
        info($status, $data)
    );

    [$status, $data] = createEvent($adminToken, "TEST {$runId} Atelier", date('Y-m-d H:i', strtotime('+9 days')), 5);
    $event2 = (int) ($data['event']['id'] ?? 0);
    $eventIds[] = $event2;
    check('Création d\'un second événement (5 places)', $status === 201 && $event2 > 0, info($status, $data));

    [$status, $data] = createEvent($adminToken, "TEST {$runId} Invalide", date('Y-m-d H:i', strtotime('+9 days')), 0);
    check('Événement sans place valide refusé', $status === 422, info($status, $data));

    [$status, $data] = createEvent($adminToken, "TEST {$runId} Invalide", 'pas une date', 5);
    check('Événement avec une date invalide refusé', $status === 422, info($status, $data));

    [$status, $data] = request('GET', '/api/events', null, $tokenA);
    $titles = array_values(array_map(
        static fn (array $e): string => $e['title'],
        array_filter($data['events'] ?? [], static fn (array $e): bool => str_starts_with($e['title'], "TEST {$runId}"))
    ));
    check(
        'Liste classée par date (le plus proche en premier)',
        $status === 200 && $titles === ["TEST {$runId} Atelier", "TEST {$runId} Conférence"],
        json_encode($titles, JSON_UNESCAPED_UNICODE)
    );

    [$status, $data] = request('PUT', "/api/events/{$event2}", [
        'title' => "TEST {$runId} Atelier",
        'event_date' => date('Y-m-d H:i', strtotime('+9 days')),
        'location' => 'Salle modifiée',
        'description' => 'Description modifiée.',
        'capacity' => 6,
    ], $adminToken);
    check(
        'Modification d\'un événement',
        $status === 200 && ($data['event']['capacity'] ?? 0) === 6 && ($data['event']['location'] ?? '') === 'Salle modifiée',
        info($status, $data)
    );

    [$status] = request('GET', '/api/events/999999999', null, $tokenA);
    check('Événement inexistant : 404', $status === 404);

    // -----------------------------------------------------------------------
    section('4. Inscriptions et QR codes');

    [$status, $data] = request('POST', "/api/events/{$event1}/register", null, $tokenA);
    $qr = (string) ($data['registration']['qr_code'] ?? '');
    $png = str_starts_with($qr, 'data:image/png;base64,') ? base64_decode(substr($qr, 22), true) : false;
    check('Inscription d\'un étudiant (201)', $status === 201, info($status, $data));
    check(
        'Le QR code est une vraie image PNG',
        is_string($png) && str_starts_with($png, "\x89PNG\r\n\x1a\n")
    );
    check(
        'Le jeton brut n\'est pas renvoyé par l\'API',
        !array_key_exists('qr_token', $data['registration'] ?? [])
    );

    [$status, $data] = request('POST', "/api/events/{$event1}/register", null, $tokenA);
    check('Double inscription au même événement refusée', $status === 409, info($status, $data));

    [$status, $data] = request('POST', "/api/events/{$event1}/register", null, $tokenB);
    check(
        'Inscription à un événement complet refusée',
        $status === 409 && str_contains((string) ($data['error'] ?? ''), 'complet'),
        info($status, $data)
    );

    [$status] = request('POST', "/api/events/{$event1}/register", null, $adminToken);
    check('Un administrateur ne peut pas s\'inscrire', $status === 403);

    [$status] = request('POST', '/api/events/999999999/register', null, $tokenA);
    check('Inscription à un événement inexistant : 404', $status === 404);

    [$status, $data] = request('GET', "/api/events/{$event1}", null, $tokenA);
    check(
        'Compteurs de l\'événement (1 inscrit, 0 place restante)',
        $status === 200 && ($data['event']['registered_count'] ?? -1) === 1 && ($data['event']['places_left'] ?? -1) === 0,
        info($status, $data)
    );

    [$status] = request('POST', "/api/events/{$event2}/register", null, $tokenB);
    check('Inscription de B à l\'atelier', $status === 201);

    [$status] = request('POST', "/api/events/{$event2}/register", null, $tokenC);
    check('Inscription de C à l\'atelier', $status === 201);

    [$status, $data] = request('GET', '/api/my-registrations', null, $tokenA);
    check(
        'Mes inscriptions : 1 billet non utilisé pour la conférence',
        $status === 200
            && count($data['registrations'] ?? []) === 1
            && ($data['registrations'][0]['event']['id'] ?? 0) === $event1
            && ($data['registrations'][0]['checked_in'] ?? true) === false,
        info($status, $data)
    );

    $ticketA = tokenFor($pdo, $emailA, $event1);
    $ticketB = tokenFor($pdo, $emailB, $event2);
    $ticketC = tokenFor($pdo, $emailC, $event2);

    check(
        'Les jetons font 64 caractères hexadécimaux',
        preg_match('/^[a-f0-9]{64}$/', $ticketA) === 1
            && preg_match('/^[a-f0-9]{64}$/', $ticketB) === 1
            && preg_match('/^[a-f0-9]{64}$/', $ticketC) === 1
    );
    check('Les jetons de trois billets sont tous différents', count(array_unique([$ticketA, $ticketB, $ticketC])) === 3);

    // -----------------------------------------------------------------------
    section('5. Scan et validation des QR codes');

    [$status, $data] = request('POST', '/api/checkin', ['token' => 'abc', 'event_id' => $event1], $adminToken);
    check('Jeton mal formé : invalide', $status === 404 && ($data['status'] ?? '') === 'invalid', info($status, $data));

    [$status, $data] = request('POST', '/api/checkin', ['token' => str_repeat('0', 64), 'event_id' => $event1], $adminToken);
    check('Jeton inconnu : invalide', $status === 404 && ($data['status'] ?? '') === 'invalid', info($status, $data));

    [$status] = request('POST', '/api/checkin', ['token' => $ticketA], $adminToken);
    check('Scan sans événement : refusé (422)', $status === 422);

    [$status, $data] = request('POST', '/api/checkin', ['token' => $ticketB, 'event_id' => $event1], $adminToken);
    check('Billet d\'un autre événement : refusé', $status === 409 && ($data['status'] ?? '') === 'wrong_event', info($status, $data));

    [$status, $data] = request('POST', '/api/checkin', ['token' => $ticketB, 'event_id' => $event2], $adminToken);
    check('Ce billet n\'avait pas été consommé : valide pour le bon événement', $status === 200 && ($data['status'] ?? '') === 'valid', info($status, $data));

    [$status, $data] = request('POST', '/api/checkin', ['token' => $ticketB, 'event_id' => $event2], $adminToken);
    check('Deuxième scan du même billet : refusé', $status === 409 && ($data['status'] ?? '') === 'already_used', info($status, $data));

    [$status, $data] = request('POST', '/api/checkin', ['token' => $ticketA, 'event_id' => $event1], $adminToken);
    check(
        'Billet valide accepté (nom de l\'étudiant renvoyé)',
        $status === 200 && ($data['status'] ?? '') === 'valid' && ($data['student_name'] ?? '') === 'Etudiant A',
        info($status, $data)
    );

    [$status, $data] = request('POST', '/api/checkin', ['token' => $ticketA, 'event_id' => $event1], $adminToken);
    check('Réutilisation du billet : refusée (aucune double entrée)', $status === 409 && ($data['status'] ?? '') === 'already_used', info($status, $data));

    [$status, $data] = request('GET', '/api/my-registrations', null, $tokenA);
    check('Le billet apparaît comme utilisé côté étudiant', ($data['registrations'][0]['checked_in'] ?? false) === true, info($status, $data));

    // -----------------------------------------------------------------------
    section('6. Concurrence (requêtes simultanées)');

    $results = parallel(array_fill(0, 5, ['POST', '/api/checkin', ['token' => $ticketC, 'event_id' => $event2], $adminToken]));
    $valid = count(array_filter($results, static fn (array $r): bool => ($r[1]['status'] ?? '') === 'valid'));
    $used = count(array_filter($results, static fn (array $r): bool => ($r[1]['status'] ?? '') === 'already_used'));
    check("5 scans simultanés du même billet : un seul accepté", $valid === 1 && $used === 4, "valides : {$valid}, déjà utilisés : {$used}");

    [$status, $data] = createEvent($adminToken, "TEST {$runId} Derniere place", date('Y-m-d H:i', strtotime('+11 days')), 1);
    $event3 = (int) ($data['event']['id'] ?? 0);
    $eventIds[] = $event3;
    check('Création d\'un événement à une seule place', $status === 201 && $event3 > 0, info($status, $data));

    $racers = [];
    for ($i = 1; $i <= 5; $i++) {
        [, $racerData] = registerUser("Etudiant Course {$i}", "{$prefix}-r{$i}@example.test", $password);
        $racers[] = (string) ($racerData['token'] ?? '');
    }

    $results = parallel(array_map(
        static fn (string $token): array => ['POST', "/api/events/{$event3}/register", null, $token],
        $racers
    ));
    $created = count(array_filter($results, static fn (array $r): bool => $r[0] === 201));
    $refused = count(array_filter($results, static fn (array $r): bool => $r[0] === 409));
    check(
        '5 inscriptions simultanées pour la dernière place : une seule acceptée',
        $created === 1 && $refused === 4,
        "acceptées : {$created}, refusées : {$refused}"
    );
    check('La base ne contient qu\'une inscription pour cet événement', countRegistrations($pdo, $event3) === 1);

    // -----------------------------------------------------------------------
    section('7. Dashboard admin');

    [$status, $data] = request('GET', '/api/admin/dashboard', null, $adminToken);
    $dashboard = $data['events'] ?? [];
    $d1 = findById($dashboard, $event1);
    $d2 = findById($dashboard, $event2);
    $d3 = findById($dashboard, $event3);

    check('Conférence : 1 inscrit, 1 entrée validée', $d1 !== null && $d1['registered_count'] === 1 && $d1['checked_in_count'] === 1, json_encode($d1));
    check('Atelier : 2 inscrits, 2 entrées validées', $d2 !== null && $d2['registered_count'] === 2 && $d2['checked_in_count'] === 2, json_encode($d2));
    check('Dernière place : 1 inscrit, 0 entrée validée', $d3 !== null && $d3['registered_count'] === 1 && $d3['checked_in_count'] === 0, json_encode($d3));

    // -----------------------------------------------------------------------
    section('8. Cohérence à la modification et à la suppression');

    [$status, $data] = request('PUT', "/api/events/{$event2}", [
        'title' => "TEST {$runId} Atelier",
        'event_date' => date('Y-m-d H:i', strtotime('+9 days')),
        'location' => 'Salle modifiée',
        'description' => 'Description modifiée.',
        'capacity' => 1,
    ], $adminToken);
    check(
        'Capacité inférieure au nombre d\'inscrits refusée',
        $status === 422 && isset($data['fields']['capacity']),
        info($status, $data)
    );

    [$status] = request('DELETE', "/api/events/{$event1}", null, $adminToken);
    check('Suppression d\'un événement', $status === 200);
    check('Ses inscriptions ont été supprimées avec lui', countRegistrations($pdo, $event1) === 0);

    [$status] = request('GET', "/api/events/{$event1}", null, $adminToken);
    check('L\'événement supprimé est introuvable (404)', $status === 404);
} finally {
    // -----------------------------------------------------------------------
    section('Nettoyage des données de test');

    foreach ($eventIds as $id) {
        if ($adminToken !== '') {
            request('DELETE', "/api/events/{$id}", null, $adminToken);
        }
    }

    // Les inscriptions des comptes supprimés disparaissent avec eux (ON DELETE CASCADE)
    $stmt = $pdo->prepare('DELETE FROM users WHERE email LIKE :pattern');
    $stmt->execute(['pattern' => "{$prefix}-%@example.test"]);
    echo "  Comptes de test supprimés : {$stmt->rowCount()}\n";

    echo "\nRésultat : {$passed} vérifications réussies, {$failed} échec(s)\n";
}

exit($failed === 0 ? 0 : 1);

