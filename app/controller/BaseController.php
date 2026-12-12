<?php
declare(strict_types=1);

namespace app\controller;

use app\model\User;
use app\repository\ProductRepository;
use app\repository\UserRepository;
use app\utils\Csrf;
use app\utils\Session;
use flight\Engine;
use PDO;

/** Outils communs à tous les contrôleurs : affichage, redirection, utilisateur connecté, CSRF. */
abstract class BaseController
{
    protected Engine $app;
    private ?User $user = null;
    private bool $userLoaded = false;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    protected function db(): PDO
    {
        return $this->app->db();
    }

    /** Données envoyées par un formulaire POST. */
    protected function input(): array
    {
        return array_filter(
            $this->app->request()->data->getData(),
            static fn ($v, $k) => is_scalar($v) || $k === 'lines',
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** Utilisateur connecté, relu dans la base (le rôle n'est jamais gardé en session), ou null. */
    protected function currentUser(): ?User
    {
        if (!$this->userLoaded) {
            $id = $_SESSION['user_id'] ?? null;
            $this->user = $id ? (new UserRepository($this->db()))->findById((int) $id) : null;
            $_SESSION['language'] = $this->user?->language ?? 'fr';
            $this->userLoaded = true;
        }
        return $this->user;
    }

    /** Renvoie l'utilisateur connecté, sinon redirige vers /login et renvoie null (le contrôleur doit alors s'arrêter). */
    protected function requireUser(): ?User
    {
        $user = $this->currentUser();
        if ($user === null) {
            Session::flash('info', 'Connectez-vous pour continuer.');
            $this->app->redirect('/login');
        }
        return $user;
    }

    /** Réservé aux administrateurs : visiteur -> /login, utilisateur simple -> 403. Renvoie null si l'accès est refusé. */
    protected function requireAdmin(?string $message = null): ?User
    {
        $user = $this->requireUser();
        if ($user === null) {
            return null;
        }
        if (!$user->isAdmin()) {
            $this->forbidden($message);
            return null;
        }
        return $user;
    }

    /** Page « accès refusé » (utilisateur connecté mais sans le droit nécessaire). */
    protected function forbidden(?string $message = null): void
    {
        $this->render('errors/403', [
            'title'   => 'Accès refusé',
            'message' => $message ?? "Vous n'avez pas les droits nécessaires pour accéder à cette page.",
        ], 403);
    }

    /** Affiche une vue dans le layout commun. $data['title'] devient le titre de la page. */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        $this->app->response()->status($status);
        $data['currentUser'] = $this->currentUser();   // disponible dans toutes les vues
        $_SESSION['language'] = $data['currentUser']?->language ?? 'fr';
        $this->app->render($view, $data, 'content');
        $user = $this->currentUser();
        $this->app->render('layout', [
            'title'       => $data['title'] ?? 'Tsenako',
            'currentUser' => $user,
            'flashes'     => Session::pullFlash(),
            'breadcrumbs' => $data['breadcrumbs'] ?? [],
            'nonce'       => (string) $this->app->get('csp_nonce'),
            'alertCount'  => $this->alertCountFor($user),
        ]);
    }

    /**
     * Notification de stock : nombre de produits en rupture ou en stock faible,
     * uniquement si l'utilisateur a activé les notifications dans son profil.
     * L'administrateur voit tous les produits, l'utilisateur les siens.
     */
    private function alertCountFor(?User $user): int
    {
        if ($user === null || !$user->notificationsEnabled) {
            return 0;
        }
        return (new ProductRepository($this->db()))->countAlerts($user->isAdmin() ? null : (int) $user->id);
    }

    /** Affiche une page d'erreur (404, 403). */
    protected function abort(int $status): void
    {
        $this->render('errors/' . $status, ['title' => 'Erreur ' . $status], $status);
    }

    /** Pour les pages réservées aux visiteurs (connexion, inscription) : un utilisateur déjà connecté va à la liste des produits. */
    protected function redirectIfLoggedIn(): bool
    {
        if ($this->currentUser() !== null) {
            $this->app->redirect('/produits');
            return true;
        }
        return false;
    }

    /**
     * Tant que l'adresse e-mail n'est pas confirmée, on peut consulter mais pas modifier les données du magasin.
     * À appeler dans toute action d'écriture (hors profil et vérification).
     */
    protected function checkVerified(): bool
    {
        if ($this->currentUser()?->isEmailVerified()) {
            return true;
        }
        Session::flash('error', 'Rien n’a été enregistré : confirmez d’abord votre adresse e-mail. Vous pouvez renvoyer le lien ci-dessous.');
        $this->app->redirect('/profil');
        return false;
    }

    /** Vérifie le jeton CSRF d'un formulaire POST ; sinon affiche 403 et renvoie false. */
    protected function checkCsrf(): bool
    {
        if (Csrf::isValid($this->input()['_csrf'] ?? null)) {
            return true;
        }
        $this->forbidden('Votre formulaire a expiré et rien n’a été enregistré. Revenez à la page précédente, rechargez-la, puis réessayez.');
        return false;
    }
}
