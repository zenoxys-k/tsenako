<?php
declare(strict_types=1);

namespace app\model;

/** Table `users`. */
class User
{
    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    public const NAME_MIN = 2;
    public const NAME_MAX = 120;
    public const PASSWORD_MIN = 8;

    public ?int $id = null;
    public string $name = '';
    public string $email = '';
    public string $passwordHash = '';
    public string $role = self::ROLE_USER;
    public ?string $createdAt = null;

    public static function fromRow(array $row): self
    {
        $u = new self();
        $u->id = isset($row['id']) ? (int) $row['id'] : null;
        $u->name = (string) ($row['name'] ?? '');
        $u->email = (string) ($row['email'] ?? '');
        $u->passwordHash = (string) ($row['password_hash'] ?? '');
        $u->role = (string) ($row['role'] ?? self::ROLE_USER);
        $u->createdAt = $row['created_at'] ?? null;
        return $u;
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
