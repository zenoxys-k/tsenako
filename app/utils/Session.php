<?php
declare(strict_types=1);

namespace app\utils;

/** Session PHP : seul l'identifiant de l'utilisateur connecté y est gardé. */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
            return;
        }
        session_start();
    }

    /** Nouvel identifiant de session (à appeler après connexion). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Vide la session (déconnexion). */
    public static function clear(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
