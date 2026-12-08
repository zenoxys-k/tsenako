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

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): array
    {
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return is_array($flashes) ? $flashes : [];
    }

    public static function clear(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
