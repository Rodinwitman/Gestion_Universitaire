<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Middleware\Auth;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\JwtService;
use PDOException;

final class AuthController
{
    public static function register(array $params): void
    {
        $data = Request::json();

        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if ($errors !== []) {
            Response::json(['error' => 'Données invalides', 'fields' => $errors], 422);
        }

        if (User::findByEmail($email) !== null) {
            Response::json(['error' => 'Un compte existe déjà avec cet e-mail'], 409);
        }

        try {
            $id = User::create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            // 23000 = violation de contrainte (UNIQUE sur l'e-mail) si deux inscriptions arrivent en même temps
            if ($e->getCode() === '23000') {
                Response::json(['error' => 'Un compte existe déjà avec cet e-mail'], 409);
            }
            throw $e;
        }

        Response::json([
            'user' => User::publicData(User::findById($id)),
            'token' => JwtService::issue($id),
        ], 201);
    }

    public static function login(array $params): void
    {
        $data = Request::json();

        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

        // La colonne de la table fait 150 caractères : on tronque pour ne jamais provoquer d'erreur SQL
        $attemptEmail = mb_substr($email, 0, 150);

        if (LoginAttempt::tooMany($attemptEmail, $ip)) {
            header('Retry-After: ' . (LoginAttempt::WINDOW_MINUTES * 60));
            Response::json([
                'error' => 'Trop de tentatives de connexion. Réessayez dans ' . LoginAttempt::WINDOW_MINUTES . ' minutes.',
            ], 429);
        }

        $user = User::findByEmail($email);

        // Un hachage est toujours vérifié, même si l'e-mail n'existe pas :
        // le temps de réponse ne révèle donc pas quels comptes existent.
        $hash = $user['password_hash'] ?? password_hash('mot-de-passe-factice', PASSWORD_DEFAULT);
        $passwordIsValid = password_verify($password, $hash);

        // Même message dans tous les cas d'échec : on ne révèle pas si l'e-mail existe
        if ($user === null || !$passwordIsValid) {
            LoginAttempt::record($attemptEmail, $ip);
            Response::json(['error' => 'Identifiants invalides'], 401);
        }

        LoginAttempt::clear($attemptEmail, $ip);

        Response::json([
            'user' => User::publicData($user),
            'token' => JwtService::issue((int) $user['id']),
        ]);
    }

    public static function me(array $params): void
    {
        $user = Auth::user();

        Response::json(['user' => User::publicData($user)]);
    }
}

