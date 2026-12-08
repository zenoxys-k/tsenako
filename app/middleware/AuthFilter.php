<?php
declare(strict_types=1);

namespace app\middleware;

use app\utils\Session;
use flight\Engine;

/** Filtre de connexion : s'exécute AVANT le contrôleur des routes protégées. */
class AuthFilter
{
    public function __construct(private Engine $app)
    {
    }

    public function before(array $params): void
    {
        if (empty($_SESSION['user_id'])) {
            Session::flash('info', 'Connectez-vous pour continuer.');
            $this->app->redirect('/login');
            exit;
        }
    }
}
