<?php

namespace app\api\v1;

use app\api\Reponse;
use app\model\CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = CommandeModel::lister();
        Reponse::ok($liste);
    }

    public static function lire(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);

        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($commande);
    }
}