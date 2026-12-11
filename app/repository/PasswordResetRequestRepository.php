<?php
declare(strict_types=1);

namespace app\repository;

use app\model\PasswordResetRequest;
use PDO;

/** Accès SQL à la table `password_reset_requests`. */
class PasswordResetRequestRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Enregistre la demande si les limites (par adresse et par IP) ne sont pas atteintes.
     * Une seule requête SQL : deux demandes simultanées ne peuvent pas dépasser la limite.
     * Les demandes refusées ne sont pas enregistrées, elles ne prolongent donc pas le blocage.
     */
    public function recordIfAllowed(string $email, string $ip): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO password_reset_requests (email, ip_address)
             SELECT :email, :ip
             WHERE (SELECT COUNT(*) FROM password_reset_requests
                    WHERE email = :email AND requested_at > datetime('now', :since)) < :max_email
               AND (SELECT COUNT(*) FROM password_reset_requests
                    WHERE ip_address = :ip AND requested_at > datetime('now', :since)) < :max_ip"
        );
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':since', '-' . PasswordResetRequest::WINDOW_MINUTES . ' minutes');
        $stmt->bindValue(':max_email', PasswordResetRequest::MAX_PER_EMAIL, PDO::PARAM_INT);
        $stmt->bindValue(':max_ip', PasswordResetRequest::MAX_PER_IP, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }
}
