<?php
declare(strict_types=1);

namespace app\service;

use app\model\LoginAttempt;
use app\model\User;
use app\model\UserToken;
use app\repository\LoginAttemptRepository;
use app\repository\UserRepository;
use app\repository\UserTokenRepository;
use app\utils\Mailer;
use app\utils\ValidationException;

/**
 * Règles métier du profil. Seuls le nom, l'e-mail et le mot de passe sont lus :
 * le rôle ne passe jamais par ici.
 */
class ProfileService
{
    public function __construct(
        private UserRepository $users,
        private LoginAttemptRepository $attempts,
        private UserTokenRepository $tokens
    ) {
    }

    /**
     * Modifie le nom et demande le changement d'e-mail (mot de passe actuel exigé).
     * L'adresse actuelle reste en place jusqu'à la confirmation de la nouvelle.
     * Renvoie true si une confirmation est à envoyer.
     */
    public function updateInfo(User $user, array $input, string $ip): bool
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $emailChanged = $email !== User::normalizeEmail($user->email);

        $errors = [];
        $length = mb_strlen($name);
        if ($length < User::NAME_MIN || $length > User::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . User::NAME_MIN . ' et ' . User::NAME_MAX . ' caractères.';
        }
        if ($emailChanged && (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        if ($emailChanged) {
            // Mot de passe d'abord : sans lui, on ne révèle pas si l'adresse est déjà prise.
            $this->checkCurrentPassword($user, (string) ($input['password'] ?? ''), 'password', $ip);
            $other = $this->users->findByEmail($email);
            if ($other !== null && $other->id !== $user->id) {
                throw new ValidationException(['email' => 'Un compte existe déjà avec cette adresse.']);
            }
        }

        $this->users->updateName((int) $user->id, $name);

        if ($emailChanged) {
            $this->users->setPendingEmail((int) $user->id, $email);
            // Un lien déjà envoyé pour une autre adresse ne doit plus fonctionner.
            $this->tokens->deleteUnused((int) $user->id, UserToken::TYPE_VERIFY);
            $this->tokens->deleteUnused((int) $user->id, UserToken::TYPE_RESET);
            Mailer::send(
                $user->email,
                'Changement d\'adresse e-mail demandé',
                "Bonjour {$name},\n\nUn changement de l'adresse de votre compte vers {$email} a été demandé.\nVotre adresse actuelle reste active tant que la nouvelle n'est pas confirmée.\nSi vous n'êtes pas à l'origine de cette demande, changez votre mot de passe : elle sera annulée."
            );
        }

        return $emailChanged;
    }

    /** Change le mot de passe, après vérification de l'ancien. */
    public function changePassword(User $user, array $input, string $ip): void
    {
        $this->checkCurrentPassword($user, (string) ($input['current_password'] ?? ''), 'current_password', $ip);

        $new = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['new_password_confirm'] ?? '');
        if (!User::passwordIsValid($new)) {
            throw new ValidationException(['new_password' => 'Le mot de passe doit contenir de ' . User::PASSWORD_MIN . ' à 72 caractères, dont une lettre et un chiffre.']);
        }
        if ($new !== $confirm) {
            throw new ValidationException(['new_password_confirm' => 'Les deux mots de passe ne correspondent pas.']);
        }

        $this->users->updatePasswordHash((int) $user->id, password_hash($new, PASSWORD_DEFAULT));
        $this->tokens->deleteUnused((int) $user->id, UserToken::TYPE_RESET);
        $this->cancelEmailChange($user);
    }

    public function cancelEmailChange(User $user): void
    {
        if ($this->users->clearPendingEmail((int) $user->id)) {
            $this->tokens->deleteUnused((int) $user->id, UserToken::TYPE_VERIFY);
        }
    }

    /** Vérifie le mot de passe actuel, avec la même limite d'essais que la connexion. */
    private function checkCurrentPassword(User $user, string $password, string $field, string $ip): void
    {
        if ($this->attempts->countRecentFailures($user->email, $ip, LoginAttempt::WINDOW_MINUTES) >= LoginAttempt::MAX_FAILURES) {
            throw new ValidationException([$field => 'Trop de tentatives. Réessayez dans ' . LoginAttempt::WINDOW_MINUTES . ' minutes.']);
        }
        if (!password_verify($password, $user->passwordHash)) {
            $this->attempts->recordFailure($user->email, $ip);
            throw new ValidationException([$field => 'Mot de passe actuel incorrect.']);
        }
        $this->attempts->clearFailures($user->email, $ip);
    }
}
