<?php
declare(strict_types=1);

namespace app\repository;

use PDO;

/** Accès SQL à la table `login_attempts` (limite d'essais de connexion). */
class LoginAttemptRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function recordFailure(string $email, string $ip): void
    {
        $stmt = $this->db->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, 0)');
        $stmt->execute([$email, $ip]);
    }

    /** Nombre d'échecs pour cet e-mail et cette IP pendant les $minutes dernières minutes. */
    public function countRecentFailures(string $email, string $ip, int $minutes): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND ip_address = ? AND success = 0
               AND attempted_at >= datetime('now', ?)"
        );
        $stmt->execute([$email, $ip, '-' . $minutes . ' minutes']);
        return (int) $stmt->fetchColumn();
    }

    /** Après une connexion réussie, on remet le compteur d'échecs à zéro. */
    public function clearFailures(string $email, string $ip): void
    {
        $stmt = $this->db->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ? AND success = 0');
        $stmt->execute([$email, $ip]);
    }
}
