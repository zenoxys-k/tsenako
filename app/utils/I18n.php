<?php
declare(strict_types=1);

namespace app\utils;

use app\model\UserPreference;

/**
 * Textes traduits. Un fichier par langue dans app/lang/ (fr.php, en.php) : chacun renvoie un tableau
 * « clé => texte ». Les vues et les contrôleurs appellent t('cle'). Une clé absente d'une langue
 * est cherchée en français, puis affichée telle quelle (on voit alors tout de suite qu'elle manque).
 */
final class I18n
{
    private static string $locale = UserPreference::DEFAULT_LANGUAGE;
    /** @var array<string, array<string, string>> */
    private static array $loaded = [];

    public static function setLocale(string $locale): void
    {
        self::$locale = UserPreference::isValidLanguage($locale) ? $locale : UserPreference::DEFAULT_LANGUAGE;
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    /** @param array<string, scalar> $params remplace {nom} par la valeur */
    public static function t(string $key, array $params = []): string
    {
        $text = self::messages(self::$locale)[$key]
            ?? self::messages(UserPreference::DEFAULT_LANGUAGE)[$key]
            ?? $key;
        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }
        return $text;
    }

    /** @return array<string, string> */
    public static function messages(string $locale): array
    {
        if (!isset(self::$loaded[$locale])) {
            $file = __DIR__ . '/../lang/' . $locale . '.php';
            self::$loaded[$locale] = UserPreference::isValidLanguage($locale) && is_file($file) ? (require $file) : [];
        }
        return self::$loaded[$locale];
    }
}
