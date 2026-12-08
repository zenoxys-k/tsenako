<?php
declare(strict_types=1);

namespace app\controller;

/** Page d'accueil. */
class HomeController extends BaseController
{
    public function index(): void
    {
        $this->render('home', ['title' => 'Accueil']);
    }
}
