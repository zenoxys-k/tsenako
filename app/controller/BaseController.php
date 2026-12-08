<?php
declare(strict_types=1);

namespace app\controller;

use app\model\User;
use app\repository\UserRepository;
use flight\Engine;
use PDO;

/** Outils communs à tous les contrôleurs : affichage, données du formulaire, utilisateur connecté. */
abstract class BaseController
{
    protected Engine $app;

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
        return $this->app->request()->data->getData();
    }

    /** Utilisateur connecté (relu dans la base à partir de l'identifiant gardé en session), ou null. */
    protected function currentUser(): ?User
    {
        $id = $_SESSION['user_id'] ?? null;
        return $id ? (new UserRepository($this->db()))->findById((int) $id) : null;
    }

    /** Affiche une vue dans le layout commun. $data['title'] devient le titre de la page. */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        $this->app->response()->status($status);
        $this->app->render($view, $data, 'content');
        $this->app->render('layout', [
            'title'       => $data['title'] ?? 'Tsenako',
            'currentUser' => $this->currentUser(),
        ]);
    }

    /** Affiche une page d'erreur (404). */
    protected function abort(int $status): void
    {
        $this->render('errors/' . $status, ['title' => 'Erreur ' . $status], $status);
    }
}
