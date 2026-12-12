<?php
declare(strict_types=1);

namespace app\model;

/** Table `user_preferences` : langue de l'interface et notifications, une ligne par utilisateur. */
class UserPreference
{
    public const LANGUAGES = ['fr', 'en'];
    public const DEFAULT_LANGUAGE = 'fr';

    public int $userId = 0;
    public string $language = self::DEFAULT_LANGUAGE;
    public bool $notificationsEnabled = true;

    public static function isValidLanguage(mixed $language): bool
    {
        return is_string($language) && in_array($language, self::LANGUAGES, true);
    }
}
