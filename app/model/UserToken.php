<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `user_tokens` : jetons de vérification d'e-mail et de réinitialisation.
 * Seule l'empreinte SHA-256 est stockée, jamais le jeton en clair.
 */
class UserToken
{
    public const TYPE_VERIFY = 'email_verify';
    public const TYPE_RESET = 'password_reset';
    public const TYPES = [self::TYPE_VERIFY, self::TYPE_RESET];

    public const TTL_RESET = 3600;    // 1 heure
    public const TTL_VERIFY = 86400;  // 24 heures

    public ?int $id = null;
    public int $userId = 0;
    public string $type = self::TYPE_RESET;
    public string $tokenHash = '';
    public string $expiresAt = '';
    public ?string $usedAt = null;
    public ?string $createdAt = null;

    public static function fromRow(array $row): self
    {
        $t = new self();
        $t->id = isset($row['id']) ? (int) $row['id'] : null;
        $t->userId = (int) ($row['user_id'] ?? 0);
        $t->type = (string) ($row['type'] ?? self::TYPE_RESET);
        $t->tokenHash = (string) ($row['token_hash'] ?? '');
        $t->expiresAt = (string) ($row['expires_at'] ?? '');
        $t->usedAt = $row['used_at'] ?? null;
        $t->createdAt = $row['created_at'] ?? null;
        return $t;
    }

    /** Jeton aléatoire à envoyer à l'utilisateur (à ne pas stocker). */
    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function ttlFor(string $type): int
    {
        return $type === self::TYPE_VERIFY ? self::TTL_VERIFY : self::TTL_RESET;
    }

    public function isUsed(): bool
    {
        return $this->usedAt !== null;
    }

    public function isExpired(?int $now = null): bool
    {
        // datetime('now') de SQLite est en UTC.
        return strtotime($this->expiresAt . ' UTC') <= ($now ?? time());
    }

    public function isValid(?int $now = null): bool
    {
        return !$this->isUsed() && !$this->isExpired($now);
    }
}
