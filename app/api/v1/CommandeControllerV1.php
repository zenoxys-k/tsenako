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

        $commande = self::validerDonnees($data, false);
        if ($commande === null) {
            return;
        }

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

        $commande = self::validerDonnees($data, true);
        if ($commande === null) {
            return;
        }

        $id = (int) $id;
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        CommandeModel::modifier($id, $commande);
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

    private static function validerDonnees(array $data, bool $miseAJour): ?array
    {
        $champsRequis = ['client', 'montant'];
        if ($miseAJour === true) {
            $champsRequis[] = 'statut';
            $champsRequis[] = 'date_cmd';
        }

        foreach ($champsRequis as $champ) {
            if (!array_key_exists($champ, $data)) {
                Reponse::erreur('Données de commande invalides', 400);
                return null;
            }
        }

        $client = $data['client'];
        $montant = filter_var($data['montant'], FILTER_VALIDATE_INT);
        if (!is_string($client) || trim($client) === '' || $montant === false || $montant < 0) {
            Reponse::erreur('Données de commande invalides', 400);
            return null;
        }

        $statut = array_key_exists('statut', $data)
            ? $data['statut']
            : CommandeModel::STATUS_PENDING;
        if (!is_string($statut) || !in_array($statut, CommandeModel::STATUSES, true)) {
            Reponse::erreur('Données de commande invalides', 400);
            return null;
        }

        $dateCommande = array_key_exists('date_cmd', $data)
            ? $data['date_cmd']
            : date('Y-m-d');
        if (!self::dateValide($dateCommande)) {
            Reponse::erreur('Données de commande invalides', 400);
            return null;
        }

        return [
            'client' => trim($client),
            'montant' => $montant,
            'statut' => $statut,
            'date_cmd' => $dateCommande
        ];
    }

    private static function dateValide($date): bool
    {
        if (!is_string($date) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1) {
            return false;
        }

        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }
}