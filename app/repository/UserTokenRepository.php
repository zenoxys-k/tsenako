<?php
declare(strict_types=1);

namespace app\repository;

use app\model\UserToken;
use PDO;

/** Accès SQL à la table `user_tokens` (réinitialisation du mot de passe, vérification de l'e-mail). */
class UserTokenRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Enregistre un jeton : seule son empreinte est stockée. Les anciens jetons non utilisés du même type sont retirés. */
    public function create(int $userId, string $type, string $tokenHash, int $ttlSeconds): void
    {
        $this->deleteUnused($userId, $type);
        $stmt = $this->db->prepare('INSERT INTO user_tokens (user_id, type, token_hash, expires_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $type, $tokenHash, gmdate('Y-m-d H:i:s', time() + $ttlSeconds)]);
    }

    public function find(string $tokenHash, string $type): ?UserToken
    {
        $stmt = $this->db->prepare('SELECT * FROM user_tokens WHERE token_hash = ? AND type = ?');
        $stmt->execute([$tokenHash, $type]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? UserToken::fromRow($row) : null;
    }

    public function markUsed(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE user_tokens SET used_at = datetime('now') WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function deleteUnused(int $userId, string $type): void
    {
        $stmt = $this->db->prepare('DELETE FROM user_tokens WHERE user_id = ? AND type = ? AND used_at IS NULL');
        $stmt->execute([$userId, $type]);
    }
}
