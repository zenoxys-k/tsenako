<?php

namespace app\api\v1;

use app\api\Reponse;
use app\model\CommandeModel;
use Flight;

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

    public static function creer(): void
    {
        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }

        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::premierMessageErreur($erreurs), 400);
            return;
        }

        $commande = self::normaliserDonnees($data);
        $id = CommandeModel::creer($commande);
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(['id' => $id], 201);
    }

    public static function modifier(string $id): void
    {
        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }

        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::premierMessageErreur($erreurs), 400);
            return;
        }

        $id = (int) $id;
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        CommandeModel::modifier($id, self::normaliserDonnees($data));
        Reponse::ok(CommandeModel::trouver($id));
    }

    public static function supprimer(string $id): void
    {
        if (!CommandeModel::supprimer((int) $id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Flight::response()->status(204);
    }

    private static function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }

        return $data;
    }

    private static function premierMessageErreur(array $erreurs): string
    {
        $ordre = ['montant', 'client', 'statut', 'date_cmd'];
        foreach ($ordre as $champ) {
            if (isset($erreurs[$champ])) {
                return $champ . ' : ' . $erreurs[$champ];
            }
        }

        $champ = array_key_first($erreurs);
        return $champ . ' : ' . $erreurs[$champ];
    }

    private static function normaliserDonnees(array $data): array
    {
        $montant = filter_var($data['montant'], FILTER_VALIDATE_INT);

        return [
            'client' => trim((string) $data['client']),
            'montant' => (int) $montant,
            'statut' => array_key_exists('statut', $data)
                ? $data['statut']
                : CommandeModel::STATUS_PENDING,
            'date_cmd' => array_key_exists('date_cmd', $data)
                ? $data['date_cmd']
                : date('Y-m-d')
        ];
    }
}