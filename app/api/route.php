<?php

use app\controller\AuthController;
use app\controller\ErrorController;
use app\controller\HomeController;
use app\controller\OrderController;
use app\controller\ProductController;
use flight\Engine;
use flight\net\Router;

/**
 * Toutes les routes de l'application.
 * Règle : une route qui modifie des données est toujours en POST (jamais en GET).
 *
 * @var Router $router
 * @var Engine $app
 */

// Adresse inconnue -> page 404 personnalisée
$app->map('notFound', function () use ($app) {
	(new ErrorController($app))->notFound();
});

// Accueil
$router->get('/', [ HomeController::class, 'index' ]);


Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
});