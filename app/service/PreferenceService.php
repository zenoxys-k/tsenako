<?php
declare(strict_types=1);

namespace app\service;

use app\model\User;
use app\repository\UserPreferenceRepository;
use app\utils\ValidationException;

/** Validation et enregistrement des préférences personnelles. */
class PreferenceService
{
    public function __construct(private UserPreferenceRepository $preferences)
    {
    }

    public function updateLanguage(User $user, array $input): void
    {
        $language = trim((string) ($input['language'] ?? ''));
        if (!in_array($language, User::LANGUAGES, true)) {
            throw new ValidationException(['language' => t('Choisissez une langue proposée.', 'Choose one of the available languages.')]);
        }
        $this->preferences->saveLanguage((int) $user->id, $language, $user->notificationsEnabled);
    }

    public function updateNotifications(User $user, array $input): void
    {
        $notifications = (string) ($input['notifications'] ?? '0');
        if (!in_array($notifications, ['0', '1'], true)) {
            throw new ValidationException(['notifications' => t('Choisissez une valeur valide pour les notifications.', 'Choose a valid notification setting.')]);
        }
        $this->preferences->saveNotifications((int) $user->id, $user->language, $notifications === '1');
    }
}
