# Événements universitaires

Application web de gestion des événements universitaires : calendrier, inscription en un clic, billets QR code, contrôle d'accès à l'entrée.

## Technologies
- Backend : PHP pur (sans framework), PDO, MariaDB, JWT (firebase/php-jwt), PHPMailer, endroid/qr-code
- Frontend : React (Vite), React Router, Axios, Tailwind CSS, html5-qrcode

## Structure
- `backend/` : API REST en PHP (`public/index.php` est le point d'entrée)
- `frontend/` : application React

## Installation en développement
1. Base de données : créer la base `evenements_univ` et son utilisateur, puis appliquer dans l'ordre
   `backend/database/schema.sql` et `backend/database/002_login_attempts.sql`.
2. Backend : `cd backend`, `composer install`, copier `.env.example` en `.env` et le remplir,
   puis `php -S localhost:8000 -t public`.
3. Frontend : `cd frontend`, `npm install`, `npm run dev` (http://localhost:5173).
4. Administrateur : `php bin/create-admin.php "Nom" email` (le mot de passe est demandé).

## Tests
Lancer l'API avec `PHP_CLI_SERVER_WORKERS=5 php -S localhost:8000 -t public`, puis `php tests/integration.php`.

## Rappels avant événement
`php bin/send-reminders.php` envoie les rappels. En production, il est planifié par cron.

## Production
Un seul domaine : Nginx sert `frontend/dist` et transmet `/api/` à PHP-FPM.
Le modèle de configuration est `backend/.env.production.example`.
