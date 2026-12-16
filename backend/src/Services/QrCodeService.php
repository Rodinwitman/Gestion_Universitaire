<?php

declare(strict_types=1);

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

final class QrCodeService
{
    /** Génère le jeton secret d'un billet : 64 caractères hexadécimaux aléatoires. */
    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /** Transforme un jeton en image PNG, renvoyée sous forme de data URI. */
    public static function dataUri(string $token): string
    {
        $builder = new Builder(
            writer: new PngWriter(),
            data: $token,
            size: 300,
            margin: 10
        );

        return $builder->build()->getDataUri();
    }
}
