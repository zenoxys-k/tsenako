<?php
declare(strict_types=1);

namespace app\repository;

use PDO;

/** Accès SQL aux préférences enregistrées pour chaque utilisateur. */
class UserPreferenceRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function saveLanguage(int $userId, string $language, bool $notificationsEnabled): void
    {
        $stmt = $this->db->prepare("INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
            VALUES (?, ?, ?, datetime('now'))
            ON CONFLICT(user_id) DO UPDATE SET
                language = excluded.language,
                updated_at = datetime('now')");
        $stmt->execute([$userId, $language, $notificationsEnabled ? 1 : 0]);
    }

    public function saveNotifications(int $userId, string $language, bool $notificationsEnabled): void
    {
        $stmt = $this->db->prepare("INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
            VALUES (?, ?, ?, datetime('now'))
            ON CONFLICT(user_id) DO UPDATE SET
                notifications_enabled = excluded.notifications_enabled,
                updated_at = datetime('now')");
        $stmt->execute([$userId, $language, $notificationsEnabled ? 1 : 0]);
    }
}
