<?php

use app\api\Reponse;
use app\controller\ErrorController;
use app\api\v1\CommandeControllerV1;

$app = Flight::app();

// Les routes API inconnues répondent en JSON; les autres gardent la 404 HTML.
$app->map('notFound', function () use ($app) {
    $url = Flight::request()->url;

    if (strncmp($url, '/api', 4) === 0) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    (new ErrorController($app))->notFound();
});

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
});