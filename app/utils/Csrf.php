<?php
declare(strict_types=1);

namespace app\utils;

/** Protection CSRF minimale basée sur un jeton stocké en session. */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    /**
     * Champs cachés de tout formulaire POST : le jeton CSRF, et un identifiant de demande à usage unique
     * (tiré au hasard à chaque affichage). Si le navigateur renvoie le même formulaire après une coupure,
     * le serveur reconnaît l'identifiant et ne crée pas de doublon (voir BaseController::claimRequest).
     */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . '<input type="hidden" name="_request_id" value="' . bin2hex(random_bytes(16)) . '">';
    }

    public static function isValid(mixed $token): bool
    {
        if (!is_string($token) || $token === '' || empty($_SESSION['_csrf'])) {
            return false;
        }
        return hash_equals((string) $_SESSION['_csrf'], $token);
    }
}
