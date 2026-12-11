<?php
declare(strict_types=1);

namespace app\service;

use app\model\AuditEntry;
use app\model\LoginAttempt;
use app\model\User;
use app\model\UserToken;
use app\repository\AuditRepository;
use app\repository\LoginAttemptRepository;
use app\repository\PasswordResetRequestRepository;
use app\repository\UserRepository;
use app\repository\UserTokenRepository;
use app\utils\Mailer;
use app\utils\ValidationException;

/** Règles métier de l'inscription et de la connexion. */
class AuthService
{
    /** Message volontairement identique que l'e-mail existe ou non (ne révèle rien). */
    private const BAD_CREDENTIALS = 'E-mail ou mot de passe incorrect.';

    /** Empreinte factice : on la vérifie quand l'e-mail est inconnu, pour que la réponse prenne le même temps. */
    private const DUMMY_HASH = '$2y$10$SfRdlfJB5uKuN9E5S5vZneQQEqZVo53NL/xQI8lZUIZR11agxreIa';

    private UserRepository $users;
    private LoginAttemptRepository $attempts;
    private UserTokenRepository $tokens;
    private PasswordResetRequestRepository $resetRequests;
    private AuditRepository $audit;
    private string $baseUrl;

    public function __construct(UserRepository $users, LoginAttemptRepository $attempts, UserTokenRepository $tokens, PasswordResetRequestRepository $resetRequests, AuditRepository $audit, string $baseUrl)
    {
        $this->users = $users;
        $this->attempts = $attempts;
        $this->tokens = $tokens;
        $this->resetRequests = $resetRequests;
        $this->audit = $audit;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /** Crée un compte (rôle 'user' imposé par la base) et renvoie son identifiant. */
    public function register(array $input): int
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? '');

        $errors = [];

        $length = mb_strlen($name);
        if ($length < User::NAME_MIN || $length > User::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . User::NAME_MIN . ' et ' . User::NAME_MAX . ' caractères.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse.';
        }

        // Politique minimale : 8 caractères, au moins 1 lettre et 1 chiffre.
        if (!User::passwordIsValid($password)) {
            $errors['password'] = 'Le mot de passe doit contenir de ' . User::PASSWORD_MIN . ' à 72 caractères, dont une lettre et un chiffre.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        // Le mot de passe n'est jamais stocké en clair, seulement son empreinte.
        return $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
    }

    /** Vérifie les identifiants et renvoie l'utilisateur connecté. */
    public function login(array $input, string $ip): User
    {
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = 'Saisissez votre e-mail.';
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Limite : 5 échecs en 15 minutes pour le même e-mail depuis la même IP.
        if ($this->attempts->countRecentFailures($email, $ip, LoginAttempt::WINDOW_MINUTES) >= LoginAttempt::MAX_FAILURES) {
            throw new ValidationException(['form' => 'Trop de tentatives. Réessayez dans ' . LoginAttempt::WINDOW_MINUTES . ' minutes.']);
        }

        $user = $this->users->findByEmail($email);
        $hash = $user !== null ? $user->passwordHash : self::DUMMY_HASH;

        if (!password_verify($password, $hash) || $user === null) {
            $this->attempts->recordFailure($email, $ip);
            // Jamais le mot de passe. Une saisie qui n'est pas une adresse n'est pas recopiée :
            // on tape parfois son mot de passe dans le champ e-mail.
            $shown = filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 190 ? $email : '(adresse invalide)';
            $this->audit->add(AuditEntry::make(
                null, AuditEntry::ACTION_LOGIN_FAILED, AuditEntry::ENTITY_USER, (int) ($user?->id ?? 0), "$shown, IP $ip"
            ));
            throw new ValidationException(['form' => self::BAD_CREDENTIALS]);
        }

        $this->attempts->clearFailures($email, $ip);
        return $user;
    }

    // ---------------------------------------------------------------------
    //  Vérification de l'adresse e-mail
    // ---------------------------------------------------------------------

    /** Envoie (dans le journal des e-mails) un lien de vérification valable 24 h. */
    public function sendVerification(User $user): void
    {
        // Priorité à la nouvelle adresse en attente ; sinon l'adresse actuelle si elle n'est pas confirmée.
        $to = $user->pendingEmail ?? ($user->isEmailVerified() ? null : $user->email);
        if ($user->id === null || $to === null) {
            return;
        }
        $token = UserToken::generate();
        $this->tokens->create($user->id, UserToken::TYPE_VERIFY, UserToken::hash($token), UserToken::TTL_VERIFY);
        Mailer::send(
            $to,
            'Confirmez votre adresse e-mail',
            "Bonjour {$user->name},\n\nPour confirmer votre adresse, ouvrez ce lien (valable 24 heures) :\n{$this->baseUrl}/verification/{$token}"
        );
    }

    /** Le lien est-il valide (existant, non utilisé, non expiré) ? */
    public function isVerificationTokenValid(string $token): bool
    {
        return $this->validToken($token, UserToken::TYPE_VERIFY) !== null;
    }

    /** Confirme l'adresse. Renvoie false si le lien est invalide ou expiré. */
    public function verifyEmail(string $token): bool
    {
        $t = $this->validToken($token, UserToken::TYPE_VERIFY);
        if ($t === null) {
            return false;
        }
        $user = $this->users->findById($t->userId);
        if ($user === null) {
            return false;
        }
        if ($user->pendingEmail === null) {
            $this->users->markEmailVerified($t->userId);
        } else {
            // L'adresse a pu être prise par un autre compte depuis la demande.
            if ($this->users->findByEmail($user->pendingEmail) !== null) {
                return false;
            }
            $this->users->confirmPendingEmail($t->userId);
            $this->tokens->deleteUnused($t->userId, UserToken::TYPE_RESET);
            Mailer::send(
                $user->email,
                'Votre adresse e-mail a été modifiée',
                "Bonjour {$user->name},\n\nL'adresse de votre compte est désormais {$user->pendingEmail}."
            );
        }
        $this->tokens->markUsed((int) $t->id);
        return true;
    }

    // ---------------------------------------------------------------------
    //  Mot de passe oublié
    // ---------------------------------------------------------------------

    /**
     * Demande de réinitialisation. Ne dit jamais si l'adresse existe : le contrôleur affiche
     * le même message dans tous les cas.
     */
    public function requestPasswordReset(string $email, string $ip): void
    {
        $email = User::normalizeEmail($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }
        // Limite vérifiée avant la recherche du compte, et sans message particulier : rien n'est révélé.
        if (!$this->resetRequests->recordIfAllowed($email, $ip)) {
            return;
        }
        $user = $this->users->findByEmail($email);
        if ($user === null || $user->id === null) {
            return;
        }
        $token = UserToken::generate();
        $this->tokens->create($user->id, UserToken::TYPE_RESET, UserToken::hash($token), UserToken::TTL_RESET);
        Mailer::send(
            $user->email,
            'Réinitialisation de votre mot de passe',
            "Bonjour {$user->name},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n{$this->baseUrl}/reinitialiser/{$token}\n\nSi vous n'avez rien demandé, ignorez ce message."
        );
    }

    public function isResetTokenValid(string $token): bool
    {
        return $this->validToken($token, UserToken::TYPE_RESET) !== null;
    }

    /** Applique le nouveau mot de passe. Le jeton est à usage unique. */
    public function resetPassword(string $token, array $input): void
    {
        $t = $this->validToken($token, UserToken::TYPE_RESET);
        if ($t === null) {
            throw new ValidationException(['form' => 'Ce lien est invalide ou a expiré. Faites une nouvelle demande.']);
        }

        $new = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['new_password_confirm'] ?? '');
        $errors = [];
        if (!User::passwordIsValid($new)) {
            $errors['new_password'] = 'Le mot de passe doit contenir de ' . User::PASSWORD_MIN . ' à 72 caractères, dont une lettre et un chiffre.';
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $this->users->updatePasswordHash($t->userId, password_hash($new, PASSWORD_DEFAULT));
        $this->tokens->markUsed((int) $t->id);
        // Une demande de changement d'adresse en cours est annulée (elle peut venir d'un intrus).
        if ($this->users->clearPendingEmail($t->userId)) {
            $this->tokens->deleteUnused($t->userId, UserToken::TYPE_VERIFY);
        }
    }

    private function validToken(string $token, string $type): ?UserToken
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $t = $this->tokens->find(UserToken::hash($token), $type);
        return ($t !== null && $t->isValid()) ? $t : null;
    }
}
