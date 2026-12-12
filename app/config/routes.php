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

// Mot de passe oublié et confirmation de l'e-mail
$a = AuthController::class;
$router->get('/mot-de-passe-oublie', [ $a, 'forgotForm' ]);
$router->post('/mot-de-passe-oublie', [ $a, 'forgot' ]);
$router->get('/reinitialiser/@token:[a-f0-9]{64}', [ $a, 'resetForm' ]);
$router->post('/reinitialiser/@token:[a-f0-9]{64}', [ $a, 'reset' ]);
$router->get('/verification/@token:[a-f0-9]{64}', [ $a, 'verifyForm' ]);
$router->post('/verification/@token:[a-f0-9]{64}', [ $a, 'verify' ]);
$router->post('/verification/renvoyer', [ $a, 'resendVerification' ]);

// Routes protégées : le filtre vérifie la connexion avant chacune d'elles.
$router->group('', function ($router) {

// Produits (l'identifiant doit être un nombre, sinon c'est une 404)
	$router->get('/produits', [ ProductController::class, 'index' ]);
	$router->get('/produits/nouveau', [ ProductController::class, 'createForm' ]);
	$router->post('/produits', [ ProductController::class, 'create' ]);
	$router->get('/produits/@id:[0-9]+', [ ProductController::class, 'show' ]);
	$router->get('/produits/@id:[0-9]+/modifier', [ ProductController::class, 'editForm' ]);
	$router->post('/produits/@id:[0-9]+/modifier', [ ProductController::class, 'update' ]);
	$router->get('/produits/@id:[0-9]+/supprimer', [ ProductController::class, 'deleteConfirm' ]);
	$router->post('/produits/@id:[0-9]+/supprimer', [ ProductController::class, 'delete' ]);
$router->get('/corbeille', [ \app\controller\TrashController::class, 'index' ]);
$router->post('/corbeille/@id:[0-9]+/restaurer', [ \app\controller\TrashController::class, 'restore' ]);
$router->post('/corbeille/@id:[0-9]+/purger', [ \app\controller\TrashController::class, 'purge' ]);

$router->post('/corbeille/categories/@id:[0-9]+/restaurer', [ \app\controller\TrashController::class, 'restoreCategory' ]);
$router->post('/corbeille/categories/@id:[0-9]+/purger', [ \app\controller\TrashController::class, 'purgeCategory' ]);

$c = \app\controller\CategoryController::class;
$router->get('/categories', [ $c, 'index' ]);
$router->get('/categories/nouveau', [ $c, 'createForm' ]);
$router->post('/categories', [ $c, 'create' ]);
$router->get('/categories/@id:[0-9]+/modifier', [ $c, 'editForm' ]);
$router->post('/categories/@id:[0-9]+/modifier', [ $c, 'update' ]);
$router->get('/categories/@id:[0-9]+/supprimer', [ $c, 'deleteConfirm' ]);
$router->post('/categories/@id:[0-9]+/supprimer', [ $c, 'delete' ]);

// Journal : réservé à l'administrateur (contrôle dans le contrôleur).
$router->get('/admin/journal', [ \app\controller\JournalController::class, 'index' ]);

$router->get('/tableau-de-bord', [ \app\controller\DashboardController::class, 'index' ]);

// Profil : toujours celui de l'utilisateur connecté (aucun identifiant dans l'adresse).
$router->get('/profil', [ \app\controller\ProfileController::class, 'show' ]);
$router->post('/profil', [ \app\controller\ProfileController::class, 'updateInfo' ]);
$router->post('/profil/preferences/langue', [ \app\controller\ProfileController::class, 'updateLanguage' ]);
$router->post('/profil/preferences/notifications', [ \app\controller\ProfileController::class, 'updateNotifications' ]);
$router->post('/profil/email/annuler', [ \app\controller\ProfileController::class, 'cancelEmailChange' ]);
$router->post('/profil/mot-de-passe', [ \app\controller\ProfileController::class, 'updatePassword' ]);

// Commandes personnelles (accès réservé aux utilisateurs connectés).
$router->get('/commandes', [ OrderController::class, 'index' ]);
$router->get('/commandes/nouvelle', [ OrderController::class, 'createForm' ]);
$router->post('/commandes', [ OrderController::class, 'create' ]);
$router->post('/commandes/@id:[0-9]+/statut', [ OrderController::class, 'changeStatus' ]);
$router->post('/commandes/@id:[0-9]+/lignes', [ OrderController::class, 'addLine' ]);
$router->post('/commandes/@id:[0-9]+/annuler', [ OrderController::class, 'managerCancel' ]);
$router->get('/commandes/@id:[0-9]+', [ OrderController::class, 'show' ]);

}, [ new \app\middleware\AuthFilter($app) ]);
