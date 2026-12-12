<?php
declare(strict_types=1);

namespace app\controller;

use app\model\User;
use app\repository\LoginAttemptRepository;
use app\repository\UserRepository;
use app\repository\UserPreferenceRepository;
use app\repository\UserTokenRepository;
use app\service\AuthService;
use app\service\PreferenceService;
use app\service\ProfileService;
use app\utils\Session;
use app\utils\ValidationException;

/** Profil de l'utilisateur connecté. L'identifiant vient toujours de la session, jamais de la requête. */
class ProfileController extends BaseController
{
    public function show(): void
    {
        $user = $this->requireUser();
        if ($user !== null) {
            $this->renderProfile($user);
        }
    }

    public function updateInfo(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf() || $this->rejectsRole($user)) {
            return;
        }
        $input = $this->input();
        try {
            $emailChanged = $this->service()->updateInfo($user, $input, (string) $this->app->request()->ip);
        } catch (ValidationException $e) {
            unset($input['password']);
            $this->renderProfile($user, $e->errors(), $input, 422);
            return;
        }

        if ($emailChanged) {
            $users = new UserRepository($this->db());
            $auth = new AuthService($users, new LoginAttemptRepository($this->db()), new UserTokenRepository($this->db()), new \app\repository\PasswordResetRequestRepository($this->db()), new \app\repository\AuditRepository($this->db()), (string) $this->app->get('app_url'));
            $auth->sendVerification($users->findById((int) $user->id));
            Session::flash('success', 'Profil mis à jour. Un lien a été envoyé à la nouvelle adresse : l’ancienne reste active jusqu’à sa confirmation.');
        } else {
            Session::flash('success', 'Profil mis à jour.');
        }
        $this->app->redirect('/profil');
    }

    public function updateLanguage(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf() || $this->rejectsRole($user)) {
            return;
        }

        $input = $this->input();
        try {
            (new PreferenceService(new UserPreferenceRepository($this->db())))->updateLanguage($user, $input);
        } catch (ValidationException $e) {
            $this->renderProfile($user, $e->errors(), $input, 422);
            return;
        }

        $_SESSION['language'] = (string) $input['language'];
        Session::flash('success', t('Préférences enregistrées.', 'Preferences saved.'));
        $this->app->redirect('/profil');
    }

    public function updateNotifications(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf() || $this->rejectsRole($user)) {
            return;
        }

        $input = $this->input();
        try {
            (new PreferenceService(new UserPreferenceRepository($this->db())))->updateNotifications($user, $input);
        } catch (ValidationException $e) {
            $this->renderProfile($user, $e->errors(), $input, 422);
            return;
        }

        Session::flash('success', t('Préférence de notification enregistrée.', 'Notification preference saved.'));
        $this->app->redirect('/profil');
    }

    public function cancelEmailChange(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf()) {
            return;
        }
        $this->service()->cancelEmailChange($user);
        Session::flash('info', 'Changement d’adresse annulé.');
        $this->app->redirect('/profil');
    }

    public function updatePassword(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf() || $this->rejectsRole($user)) {
            return;
        }
        try {
            $this->service()->changePassword($user, $this->input(), (string) $this->app->request()->ip);
        } catch (ValidationException $e) {
            $this->renderProfile($user, $e->errors(), [], 422);
            return;
        }
        Session::regenerate();
        Session::flash('success', 'Mot de passe modifié.');
        $this->app->redirect('/profil');
    }

    /**
     * Refuse toute requête de profil qui contient un champ « rôle », et n'enregistre rien.
     * On lit les données brutes : input() écarterait un tableau comme role[]=admin.
     */
    private function rejectsRole(User $user): bool
    {
        $request = $this->app->request();
        foreach (array_keys($request->data->getData() + $request->query->getData()) as $key) {
            if (in_array(mb_strtolower(trim((string) $key)), ['role', 'rôle'], true)) {
                $this->renderProfile($user, ['form' => 'Requête refusée : le rôle ne peut pas être modifié depuis le profil.'], [], 422);
                return true;
            }
        }
        return false;
    }

    private function service(): ProfileService
    {
        return new ProfileService(
            new UserRepository($this->db()),
            new LoginAttemptRepository($this->db()),
            new UserTokenRepository($this->db())
        );
    }

    private function renderProfile(User $user, array $errors = [], array $old = [], int $status = 200): void
    {
        $this->render('profile/index', [
            'title'       => t('Mon profil', 'My profile'),
            'user'        => $user,
            'errors'      => $errors,
            'old'         => $old,
            'breadcrumbs' => [[t('Accueil', 'Home'), '/'], [t('Mon profil', 'My profile'), null]],
        ], $status);
    }
}
