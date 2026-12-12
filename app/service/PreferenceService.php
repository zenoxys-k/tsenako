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
        $this->preferences->saveLanguage((int) $user->id, $language);
    }
}
