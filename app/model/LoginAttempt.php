<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `login_attempts` : tentatives de connexion par e-mail et adresse IP.
 */
class LoginAttempt
{
    public const MAX_FAILURES = 5;
    public const WINDOW_MINUTES = 15;

    public ?int $id = null;
    public string $email = '';
    public string $ipAddress = '';
    public bool $success = false;
    public ?string $attemptedAt = null;

    public static function fromRow(array $row): self
    {
        $a = new self();
        $a->id = isset($row['id']) ? (int) $row['id'] : null;
        $a->email = (string) ($row['email'] ?? '');
        $a->ipAddress = (string) ($row['ip_address'] ?? '');
        $a->success = (bool) ($row['success'] ?? 0);
        $a->attemptedAt = $row['attempted_at'] ?? null;
        return $a;
    }
}
