<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Envoi d'e-mails. Il n'y a pas de serveur d'envoi configuré : chaque message est écrit dans
 * app/log/mails.log (utile en développement). Pour un vrai envoi, remplacer le corps de send().
 */
class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        // Pas de saut de ligne dans les champs d'en-tête : évite d'inventer des lignes dans le journal.
        $to = str_replace(["\r", "\n"], ' ', $to);
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        $entry = '[' . gmdate('Y-m-d H:i:s') . " UTC] À : {$to} | Objet : {$subject}\n{$body}\n\n";
        @file_put_contents(__DIR__ . '/../log/mails.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
