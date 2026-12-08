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

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    public static function isValid(mixed $token): bool
    {
        if (!is_string($token) || $token === '' || empty($_SESSION['_csrf'])) {
            return false;
        }
        return hash_equals((string) $_SESSION['_csrf'], $token);
    }
}
