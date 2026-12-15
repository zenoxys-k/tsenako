<?php

namespace app\api\v1;

use app\model\CommandeModel;
use Flight;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Flight::json($liste);
    }

    public static function lire(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);

        if ($commande === null) {
            Flight::json(['error' => 'Commande introuvable'], 404);
            return;
        }

        Flight::json($commande);
    }
}