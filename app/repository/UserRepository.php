<?php
declare(strict_types=1);

namespace app\repository;

use app\model\User;
use PDO;

/** Accès SQL à la table `users`. */
class UserRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? User::fromRow($row) : null;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    /** Crée un compte. Le rôle n'est pas fourni : la base applique 'user' par défaut. */
    public function create(string $name, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$name, $email, $passwordHash]);
        return (int) $this->db->lastInsertId();
    }

    /** Met à jour le profil. Le rôle et l'e-mail ne sont jamais modifiables ici. */
    public function updateProfile(int $id, string $name, string $language, bool $notifications): void
    {
        $stmt = $this->db->prepare("UPDATE users SET name = ?, language = ?, notifications = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$name, $language, $notifications ? 1 : 0, $id]);
    }

    /** Modifie le nom et l'e-mail ; un nouvel e-mail redevient « non confirmé ». Le rôle n'est pas dans la requête. */
    public function updateIdentity(int $id, string $name, string $email, bool $resetVerification): void
    {
        $verification = $resetVerification ? 'email_verified_at = NULL, ' : '';
        $stmt = $this->db->prepare("UPDATE users SET name = ?, email = ?, {$verification}updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$name, $email, $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$hash, $id]);
    }

    public function markEmailVerified(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE users SET email_verified_at = datetime('now'), updated_at = datetime('now') WHERE id = ? AND email_verified_at IS NULL");
        $stmt->execute([$id]);
    }
}
