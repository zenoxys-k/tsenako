<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\AuditRepository;
use app\repository\LoginAttemptRepository;
use app\repository\PasswordResetRequestRepository;
use app\repository\UserRepository;
use app\repository\UserTokenRepository;
use app\service\AuthService;
use app\utils\Session;
use app\utils\ValidationException;

/** Inscription, connexion, déconnexion. */
class AuthController extends BaseController
{
    private function service(): AuthService
    {
        return new AuthService(
            new UserRepository($this->db()),
            new LoginAttemptRepository($this->db()),
            new UserTokenRepository($this->db()),
            new PasswordResetRequestRepository($this->db()),
            new AuditRepository($this->db()),
            (string) $this->app->get('app_url')
        );
    }

    public function registerForm(): void
    {
        if ($this->redirectIfLoggedIn()) {
            return;
        }
        $this->render('auth/register', ['title' => 'Inscription', 'errors' => [], 'old' => [], 'breadcrumbs' => [['Accueil', '/'], ['Inscription', null]]]);
    }

    public function register(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $service = $this->service();
            $userId = $service->register($input);
            $created = (new UserRepository($this->db()))->findById($userId);
            if ($created !== null) {
                $service->sendVerification($created);
            }
        } catch (ValidationException $e) {
            // On réaffiche le formulaire avec les erreurs et les valeurs saisies (sauf les mots de passe).
            unset($input['password'], $input['password_confirm']);
            $this->render('auth/register', ['title' => 'Inscription', 'errors' => $e->errors(), 'old' => $input, 'breadcrumbs' => [['Accueil', '/'], ['Inscription', null]]], 422);
            return;
        }
        Session::flash('success', 'Compte créé. Un lien de confirmation a été envoyé à votre adresse e-mail. Vous pouvez déjà vous connecter.');
        $this->app->redirect('/login');
    }

    public function loginForm(): void
    {
        if ($this->redirectIfLoggedIn()) {
            return;
        }
        $this->render('auth/login', ['title' => 'Connexion', 'errors' => [], 'old' => [], 'breadcrumbs' => [['Accueil', '/'], ['Connexion', null]]]);
    }

    public function login(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $input = $this->input();
        try {
            $user = $this->service()->login($input, (string) $this->app->request()->ip);
        } catch (ValidationException $e) {
            unset($input['password']);
            $this->render('auth/login', ['title' => 'Connexion', 'errors' => $e->errors(), 'old' => $input, 'breadcrumbs' => [['Accueil', '/'], ['Connexion', null]]], 422);
            return;
        }
        Session::regenerate();               // nouvel identifiant de session après connexion
        $_SESSION['user_id'] = $user->id;    // seul l'identifiant est gardé en session
        Session::flash('success', 'Bienvenue, ' . $user->name . ' !');
        $this->app->redirect('/produits');
    }

    /** Déconnexion : uniquement en POST (un simple lien GET ne doit pas pouvoir déconnecter). */
    public function logout(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        Session::clear();
        Session::flash('info', 'Vous êtes déconnecté.');
        $this->app->redirect('/');
    }

    // ---------------------------------------------------------------------
    //  Mot de passe oublié
    // ---------------------------------------------------------------------

    public function forgotForm(): void
    {
        if ($this->redirectIfLoggedIn()) {
            return;
        }
        $this->render('auth/forgot', ['title' => 'Mot de passe oublié', 'old' => [], 'breadcrumbs' => [['Accueil', '/'], ['Connexion', '/login'], ['Mot de passe oublié', null]]]);
    }

    public function forgot(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $email = trim((string) ($this->input()['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->render('auth/forgot', ['title' => 'Mot de passe oublié', 'old' => ['email' => $email], 'errors' => ['email' => 'Saisissez une adresse e-mail valide.'], 'breadcrumbs' => [['Accueil', '/'], ['Connexion', '/login'], ['Mot de passe oublié', null]]], 422);
            return;
        }
        $this->service()->requestPasswordReset($email, (string) $this->app->request()->ip);
        // Même message que l'adresse existe ou non : on ne révèle rien.
        Session::flash('info', "Si un compte existe pour cette adresse, un lien de réinitialisation vient d'être envoyé. Il est valable 1 heure.");
        $this->app->redirect('/login');
    }

    public function resetForm(string $token): void
    {
        if ($this->redirectIfLoggedIn()) {
            return;
        }
        $this->renderReset($token, [], $this->service()->isResetTokenValid($token));
    }

    public function reset(string $token): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        try {
            $this->service()->resetPassword($token, $this->input());
        } catch (ValidationException $e) {
            // On ne ré-affiche jamais un mot de passe ; un lien invalide est signalé sur la page.
            $this->renderReset($token, $e->errors(), $this->service()->isResetTokenValid($token));
            return;
        }
        Session::flash('success', 'Mot de passe modifié. Connectez-vous avec le nouveau.');
        $this->app->redirect('/login');
    }

    private function renderReset(string $token, array $errors, bool $valid): void
    {
        $this->render('auth/reset', [
            'title' => 'Nouveau mot de passe', 'token' => $token, 'errors' => $errors, 'valid' => $valid,
            'breadcrumbs' => [['Accueil', '/'], ['Connexion', '/login'], ['Nouveau mot de passe', null]],
        ], $errors ? 422 : 200);
    }

    // ---------------------------------------------------------------------
    //  Vérification de l'adresse e-mail (GET : page de confirmation, POST : action)
    // ---------------------------------------------------------------------

    public function verifyForm(string $token): void
    {
        $this->render('auth/verify', [
            'title' => "Confirmer l'adresse e-mail", 'token' => $token, 'valid' => $this->service()->isVerificationTokenValid($token),
            'breadcrumbs' => [['Accueil', '/'], ["Confirmer l'adresse e-mail", null]],
        ]);
    }

    public function verify(string $token): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        if ($this->service()->verifyEmail($token)) {
            Session::flash('success', 'Adresse e-mail confirmée. Merci !');
        } else {
            Session::flash('error', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau depuis la page des produits.');
        }
        $this->app->redirect($this->currentUser() ? '/produits' : '/login');
    }

    public function resendVerification(): void
    {
        $user = $this->requireUser();
        if (!$user || !$this->checkCsrf()) {
            return;
        }
        if ($user->isEmailVerified() && $user->pendingEmail === null) {
            Session::flash('info', 'Votre adresse est déjà confirmée.');
        } else {
            $this->service()->sendVerification($user);
            Session::flash('success', 'Un nouveau lien de confirmation vient de vous être envoyé.');
        }
        $this->app->redirect('/produits');
    }
}
