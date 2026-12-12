<?php
declare(strict_types=1);

namespace app\repository;

use app\model\UserPreference;
use PDO;

/** Accès SQL à la table `user_preferences`. */
class UserPreferenceRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** Préférences de l'utilisateur ; valeurs par défaut s'il n'en a jamais enregistré. */
    public function find(int $userId): UserPreference
    {
        $stmt = $this->db->prepare('SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $pref = new UserPreference();
        $pref->userId = $userId;
        if ($row) {
            $pref->language = UserPreference::isValidLanguage($row['language']) ? $row['language'] : UserPreference::DEFAULT_LANGUAGE;
            $pref->notificationsEnabled = (int) $row['notifications_enabled'] === 1;
        }
        return $pref;
    }

    /** Enregistre (ou remplace) les préférences : une seule ligne par utilisateur. */
    public function save(UserPreference $pref): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
             VALUES (?, ?, ?, datetime('now'))
             ON CONFLICT (user_id) DO UPDATE SET
                 language = excluded.language,
                 notifications_enabled = excluded.notifications_enabled,
                 updated_at = excluded.updated_at"
        );
        $stmt->execute([$pref->userId, $pref->language, $pref->notificationsEnabled ? 1 : 0]);
    }
}
