<?php
// Petites fonctions utilisables directement dans les vues.

/** Échappe une valeur avant de l'afficher en HTML (protection XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Affiche un prix en Ariary : 150000 -> "150 000 Ar". */
function money(int $amount): string
{
    return number_format($amount, 0, ',', "\u{202F}") . ' Ar';
}

function query_url(string $path, array $query = []): string
{
    return $query ? $path . '?' . http_build_query($query) : $path;
}

function date_fr(?string $date): string
{
    return $date ? date('d/m/Y H:i', strtotime($date)) : '—';
}

/** Texte traduit dans la langue de l'utilisateur connecté (voir app/lang/). */
function t(string $key, array $params = []): string
{
    return \app\utils\I18n::t($key, $params);
}
