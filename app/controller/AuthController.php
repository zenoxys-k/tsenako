<?php
declare(strict_types=1);

namespace app\controller;

use app\repository\UserRepository;
use app\service\AuthService;
use app\utils\Session;
use app\utils\ValidationException;

/** Inscription, connexion, déconnexion. */
class AuthController extends BaseController
{
    private function service(): AuthService
    {
        return new AuthService(new UserRepository($this->db()));
    }

    public function registerForm(): void
    {
        $this->render('auth/register', ['title' => 'Inscription', 'errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        $input = $this->input();
        try {
            $this->service()->register($input);
        } catch (ValidationException $e) {
            // On réaffiche le formulaire avec les erreurs et les valeurs saisies (sauf les mots de passe).
            unset($input['password'], $input['password_confirm']);
            $this->render('auth/register', ['title' => 'Inscription', 'errors' => $e->errors(), 'old' => $input], 422);
            return;
        }
        $this->app->redirect('/login');
    }

    public function loginForm(): void
    {
        $this->render('auth/login', ['title' => 'Connexion', 'errors' => [], 'old' => []]);
    }

    public function login(): void
    {
        $input = $this->input();
        try {
            $user = $this->service()->login($input);
        } catch (ValidationException $e) {
            unset($input['password']);
            $this->render('auth/login', ['title' => 'Connexion', 'errors' => $e->errors(), 'old' => $input], 422);
            return;
        }
        Session::regenerate();               // nouvel identifiant de session après connexion
        $_SESSION['user_id'] = $user->id;    // seul l'identifiant est gardé en session
        $this->app->redirect('/produits');
    }

    /** Déconnexion : uniquement en POST (un simple lien GET ne doit pas pouvoir déconnecter). */
    public function logout(): void
    {
        Session::clear();
        $this->app->redirect('/');
    }
}
