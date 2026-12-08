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

// Inscription, connexion, déconnexion
$router->get('/register', [ AuthController::class, 'registerForm' ]);
$router->post('/register', [ AuthController::class, 'register' ]);
$router->get('/login', [ AuthController::class, 'loginForm' ]);
$router->post('/login', [ AuthController::class, 'login' ]);
$router->post('/logout', [ AuthController::class, 'logout' ]);

// Commandes personnelles (accès réservé aux utilisateurs connectés).
$router->get('/commandes', [ OrderController::class, 'index' ]);
$router->get('/commandes/nouvelle', [ OrderController::class, 'createForm' ]);
$router->post('/commandes', [ OrderController::class, 'create' ]);
$router->post('/commandes/@id:[0-9]+/statut', [ OrderController::class, 'changeStatus' ]);
$router->get('/commandes/@id:[0-9]+', [ OrderController::class, 'show' ]);

// Produits (l'identifiant doit être un nombre, sinon c'est une 404)
$router->get('/produits', [ ProductController::class, 'index' ]);
$router->get('/produits/nouveau', [ ProductController::class, 'createForm' ]);
$router->post('/produits', [ ProductController::class, 'create' ]);
$router->get('/produits/@id:[0-9]+', [ ProductController::class, 'show' ]);
$router->get('/produits/@id:[0-9]+/modifier', [ ProductController::class, 'editForm' ]);
$router->post('/produits/@id:[0-9]+/modifier', [ ProductController::class, 'update' ]);
$router->get('/produits/@id:[0-9]+/supprimer', [ ProductController::class, 'deleteConfirm' ]);
$router->post('/produits/@id:[0-9]+/supprimer', [ ProductController::class, 'delete' ]);
