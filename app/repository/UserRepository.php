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
        $stmt = $this->db->prepare('SELECT users.*, user_preferences.language AS preference_language,
                user_preferences.notifications_enabled AS preference_notifications
            FROM users LEFT JOIN user_preferences ON user_preferences.user_id = users.id
            WHERE users.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare('SELECT users.*, user_preferences.language AS preference_language,
                user_preferences.notifications_enabled AS preference_notifications
            FROM users LEFT JOIN user_preferences ON user_preferences.user_id = users.id
            WHERE users.email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? User::fromRow($row) : null;
    }

    /** @return array<int,string> identifiant => « nom (e-mail) » */
    public function labels(): array
    {
        $rows = $this->db->query('SELECT id, name, email FROM users ORDER BY name, id')->fetchAll(PDO::FETCH_ASSOC);
        return array_column(array_map(static fn ($r) => [(int) $r['id'], $r['name'] . ' (' . $r['email'] . ')'], $rows), 1, 0);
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

    public function updateName(int $id, string $name): void
    {
        $stmt = $this->db->prepare("UPDATE users SET name = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$name, $id]);
    }

    /** Mémorise la nouvelle adresse : `email` ne change pas tant qu'elle n'est pas confirmée. */
    public function setPendingEmail(int $id, string $email): void
    {
        $stmt = $this->db->prepare("UPDATE users SET pending_email = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$email, $id]);
    }

    /** Abandonne le changement d'adresse. Renvoie true s'il y en avait un. */
    public function clearPendingEmail(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET pending_email = NULL, updated_at = datetime('now') WHERE id = ? AND pending_email IS NOT NULL");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    /** La nouvelle adresse, confirmée, remplace l'ancienne. */
    public function confirmPendingEmail(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET email = pending_email, pending_email = NULL, email_verified_at = datetime('now'),
                    updated_at = datetime('now')
             WHERE id = ? AND pending_email IS NOT NULL"
        );
        $stmt->execute([$id]);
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
