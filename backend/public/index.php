<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CheckInController;
use App\Controllers\DashboardController;
use App\Controllers\EventController;
use App\Controllers\RegistrationController;
use App\Core\Database;
use App\Core\Response;
use App\Core\Router;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->load();

// --- En-têtes de sécurité (toutes les réponses de l'API) ---
header_remove('X-Powered-By');                       // ne pas annoncer la version de PHP
header('X-Content-Type-Options: nosniff');           // le navigateur ne "devine" pas le type du contenu
header('Cache-Control: no-store');                   // les réponses (jetons, QR) ne sont jamais mises en cache
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

// --- CORS : autorise le frontend React à appeler l'API ---
header('Access-Control-Allow-Origin: ' . $_ENV['CORS_ORIGIN']);
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

// Le navigateur envoie d'abord une requête OPTIONS ("preflight") pour demander la permission
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// --- Toute erreur non prévue devient une réponse JSON 500 ---
set_exception_handler(function (Throwable $e): void {
    error_log($e->getMessage());
    $body = ['error' => 'Erreur interne du serveur'];
    if (($_ENV['APP_ENV'] ?? 'production') === 'local') {
        $body['detail'] = $e->getMessage();
    }
    Response::json($body, 500);
});

// --- Routes ---
$router = new Router();

$router->add('GET', '/api/health', function (array $params): void {
    Database::connection()->query('SELECT 1');
    Response::json(['status' => 'ok', 'database' => 'connected']);
});

// Authentification
$router->add('POST', '/api/register', [AuthController::class, 'register']);
$router->add('POST', '/api/login', [AuthController::class, 'login']);
$router->add('GET', '/api/me', [AuthController::class, 'me']);

// Événements
$router->add('GET', '/api/events', [EventController::class, 'index']);
$router->add('GET', '/api/events/{id}', [EventController::class, 'show']);
$router->add('POST', '/api/events', [EventController::class, 'store']);
$router->add('PUT', '/api/events/{id}', [EventController::class, 'update']);
$router->add('DELETE', '/api/events/{id}', [EventController::class, 'destroy']);

// Inscriptions
$router->add('POST', '/api/events/{id}/register', [RegistrationController::class, 'store']);
$router->add('GET', '/api/my-registrations', [RegistrationController::class, 'mine']);

// Contrôle d'accès (scan des QR codes)
$router->add('POST', '/api/checkin', [CheckInController::class, 'scan']);

// Dashboard
$router->add('GET', '/api/admin/dashboard', [DashboardController::class, 'admin']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);

