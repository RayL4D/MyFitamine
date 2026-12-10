<?php

namespace App\Libraries;

/**
 * Garde l'utilisateur de la requête en cours (rempli par le filtre DemoUser).
 * Plus tard, on le remplira avec l'utilisateur connecté via Shield.
 */
class CurrentUser
{
    private static ?array $user = null;

    public static function set(array $user): void
    {
        self::$user = $user;
    }

    public static function get(): ?array
    {
        return self::$user;
    }

    public static function id(): int
    {
        return (int) self::$user['id'];
    }

    public static function estBureau(): bool
    {
        return self::$user !== null && self::$user['role'] === 'bureau';
    }
}
