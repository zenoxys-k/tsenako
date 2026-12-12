<?php
declare(strict_types=1);

namespace app\controller;

use app\model\User;
use app\repository\ProcessedRequestRepository;
use app\repository\ProductRepository;
use app\repository\UserRepository;
use app\utils\Csrf;
use app\utils\I18n;
use app\utils\Session;
use flight\Engine;
use PDO;

/** Outils communs à tous les contrôleurs : affichage, redirection, utilisateur connecté, CSRF. */
abstract class BaseController
{
    protected Engine $app;
    private ?User $user = null;
    private bool $userLoaded = false;
    /** Écouteur « la demande a abouti à une redirection » de la requête en cours (voir claimRequest). */
    private static ?\Closure $redirectListener = null;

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
            $this->userLoaded = true;
            // La langue choisie par l'utilisateur (table user_preferences) s'applique dès qu'on le connaît.
            I18n::setLocale($this->user->language ?? \app\model\UserPreference::DEFAULT_LANGUAGE);
        }
        return $this->user;
    }

    /** Renvoie l'utilisateur connecté, sinon redirige vers /login et renvoie null (le contrôleur doit alors s'arrêter). */
    protected function requireUser(): ?User
    {
        $user = $this->currentUser();
        if ($user === null) {
            Session::flash('info', t('login.required'));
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
            'title'   => t('error.403.title'),
            'message' => $message ?? t('error.403.text'),
        ], 403);
    }

    /** Affiche une vue dans le layout commun. $data['title'] devient le titre de la page. */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        $this->app->response()->status($status);
        $data['currentUser'] = $this->currentUser();   // disponible dans toutes les vues (et fixe la langue)
        $this->app->render($view, $data, 'content');
        $user = $this->currentUser();
        $this->app->render('layout', [
            'title'       => $data['title'] ?? t('app.name'),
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
        $this->render('errors/' . $status, ['title' => $status === 404 ? t('error.404.title') : t('error.403.title')], $status);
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

    /**
     * Vérifie le jeton CSRF d'un formulaire POST, puis l'identifiant de demande (anti-doublon).
     * Sinon affiche 403 ou redirige, et renvoie false : le contrôleur doit alors s'arrêter.
     */
    protected function checkCsrf(): bool
    {
        if (!Csrf::isValid($this->input()['_csrf'] ?? null)) {
            $this->forbidden(t('error.csrf'));
            return false;
        }
        return $this->claimRequest();
    }

    /**
     * Anti-doublon (étape 4). Un formulaire renvoyé après une coupure porte le même `_request_id` :
     * la première fois on traite et on retient où la demande a redirigé ; ensuite, on renvoie
     * simplement vers ce résultat avec un message, sans rejouer l'action (pas de second produit,
     * de seconde commande, de seconde ligne…). Sans identifiant (ancien formulaire, test), on traite normalement.
     */
    private function claimRequest(): bool
    {
        $requestId = $this->input()['_request_id'] ?? null;
        if (!is_string($requestId) || preg_match('/^[a-f0-9]{32}$/', $requestId) !== 1) {
            return true;
        }
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $repo = new ProcessedRequestRepository($this->db());
        // Le dispatcher d'événements de Flight est partagé : l'écouteur d'une demande précédente
        // (qui n'a pas redirigé, ex. saisie refusée) ne doit pas se déclencher pour celle-ci.
        $events = $this->app->eventDispatcher();
        if (self::$redirectListener !== null) {
            $events->removeListener('flight.redirect', self::$redirectListener);
            self::$redirectListener = null;
        }
        $state = $repo->claim($requestId, $this->currentUser()?->id, $path);

        if ($state === ProcessedRequestRepository::NEW || $state === ProcessedRequestRepository::RETRY) {
            // Quand l'action aboutit, elle redirige : on retient cette adresse pour un éventuel nouvel essai.
            // L'écouteur se retire lui-même dès qu'il a servi.
            $listener = static function (string $url) use ($repo, $requestId, $events, &$listener): void {
                $repo->markDone($requestId, $url);
                $events->removeListener('flight.redirect', $listener);
                self::$redirectListener = null;
            };
            self::$redirectListener = $listener;
            $events->on('flight.redirect', $listener);
            return true;
        }

        if ($state === ProcessedRequestRepository::DONE) {
            $row = $repo->find($requestId);
            $target = (string) ($row['result_url'] ?? '/');
            Session::flash('info', t('net.duplicate'));
        } else {
            $target = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? '/'), PHP_URL_PATH);
            Session::flash('info', t('net.busy'));
        }
        // Redirection interne seulement (jamais vers un autre site).
        $this->app->redirect(str_starts_with($target, '/') && !str_starts_with($target, '//') ? $target : '/');
        return false;
    }
}
