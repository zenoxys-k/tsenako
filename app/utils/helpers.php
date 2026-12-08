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
