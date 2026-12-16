<?php

declare(strict_types=1);

use App\Models\User;
use Dotenv\Dotenv;

// Script à lancer uniquement en ligne de commande
if (PHP_SAPI !== 'cli') {
    exit("Ce script s'utilise uniquement en ligne de commande.\n");
}

require __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->load();

if ($argc !== 3) {
    exit("Usage : php bin/create-admin.php \"Nom\" email\n");
}

[, $name, $email] = $argv;
$email = strtolower(trim($email));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Adresse e-mail invalide.\n");
}
if (User::findByEmail($email) !== null) {
    exit("Un compte existe déjà avec cet e-mail.\n");
}

// Le mot de passe est demandé sans être affiché : il ne reste ni à l'écran ni dans l'historique du terminal
echo 'Mot de passe (8 à 72 caractères, non affiché) : ';
system('stty -echo');
$password = rtrim((string) fgets(STDIN), "\r\n");
system('stty echo');
echo "\n";

if (strlen($password) < 8 || strlen($password) > 72) {
    exit("Le mot de passe doit contenir entre 8 et 72 caractères.\n");
}

User::create($name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin');

echo "Administrateur créé : {$email}\n";
