<?php
declare(strict_types=1);

namespace app\controller;

use app\model\User;
use app\model\UserPreference;
use app\repository\UserPreferenceRepository;
use app\utils\I18n;
use app\repository\LoginAttemptRepository;
use app\repository\UserRepository;
use app\repository\UserTokenRepository;
use app\service\AuthService;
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
            Session::flash('success', t('profile.updated'));
        }
        $this->app->redirect('/profil');
    }

    /**
     * Préférences (langue, notifications) : enregistrées dans la table user_preferences, pour l'utilisateur
     * connecté seulement (l'identifiant vient de la session). La langue doit être dans la liste autorisée.
     */
    public function updatePreferences(): void
    {
        $user = $this->requireUser();
        if ($user === null || !$this->checkCsrf() || $this->rejectsRole($user)) {
            return;
        }
        $input = $this->input();
        $language = $input['language'] ?? null;
        if (!UserPreference::isValidLanguage($language)) {
            $this->renderProfile($user, ['language' => t('prefs.invalid_lang')], [], 422);
            return;
        }
        $pref = new UserPreference();
        $pref->userId = (int) $user->id;
        $pref->language = $language;
        $pref->notificationsEnabled = ($input['notifications'] ?? '') === '1'; // case décochée = champ absent
        (new UserPreferenceRepository($this->db()))->save($pref);

        // Le message est dit dans la nouvelle langue : elle s'applique tout de suite.
        I18n::setLocale($pref->language);
        Session::flash('success', t('prefs.saved'));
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
            'title'       => t('profile.title'),
            'user'        => $user,
            'errors'      => $errors,
            'old'         => $old,
            'breadcrumbs' => [[t('nav.home'), '/'], [t('profile.title'), null]],
        ], $status);
    }
}
