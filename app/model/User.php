<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `users` : identité, authentification, rôle et préférences.
 */
class User
{
    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';
    public const ROLES = [self::ROLE_USER, self::ROLE_ADMIN];

    public const LANGUAGES = UserPreference::LANGUAGES;

    public const NAME_MIN = 2;
    public const NAME_MAX = 120;
    public const PASSWORD_MIN = 8;

    public ?int $id = null;
    public string $name = '';
    public string $email = '';
    public string $passwordHash = '';
    public string $role = self::ROLE_USER;
    public ?string $emailVerifiedAt = null;
    public ?string $pendingEmail = null;
    public string $language = 'fr';
    public bool $notificationsEnabled = true;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;

    public static function fromRow(array $row): self
    {
        $u = new self();
        $u->id = isset($row['id']) ? (int) $row['id'] : null;
        $u->name = (string) ($row['name'] ?? '');
        $u->email = (string) ($row['email'] ?? '');
        $u->passwordHash = (string) ($row['password_hash'] ?? '');
        $u->role = (string) ($row['role'] ?? self::ROLE_USER);
        $u->emailVerifiedAt = $row['email_verified_at'] ?? null;
        $u->pendingEmail = $row['pending_email'] ?? null;
        // Préférences : colonnes issues de la jointure avec user_preferences (absentes = valeurs par défaut).
        $u->language = UserPreference::isValidLanguage($row['pref_language'] ?? null) ? $row['pref_language'] : UserPreference::DEFAULT_LANGUAGE;
        $u->notificationsEnabled = ((int) ($row['pref_notifications'] ?? 1)) === 1;
        $u->createdAt = $row['created_at'] ?? null;
        $u->updatedAt = $row['updated_at'] ?? null;
        return $u;
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /** Politique minimale : 8 caractères, au moins 1 lettre et 1 chiffre. */
    public static function passwordIsValid(string $password): bool
    {
        return strlen($password) >= self::PASSWORD_MIN
            && strlen($password) <= 72
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }

    public function roleLabel(): string
    {
        return t($this->isAdmin() ? 'role.admin' : 'role.user');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    /** Sans le hachage du mot de passe : sûr à passer aux vues. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'email_verified_at' => $this->emailVerifiedAt,
            'language' => $this->language,
            'notifications' => $this->notificationsEnabled,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
