
<?php

declare(strict_types=1);

namespace app\model;

use Flight;
use PDO;

/** Table `commandes`. */
class CommandeModel
{
    public const STATUS_PENDING = 'en_attente';
    public const STATUS_VALIDATED = 'validee';
    public const STATUS_DELIVERED = 'livree';
    public const STATUS_CANCELLED = 'annulee';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_VALIDATED,
        self::STATUS_DELIVERED,
        self::STATUS_CANCELLED
    ];

    public ?int $id = null;
    public string $customerName = '';
    public int $total = 0;
    public string $status = self::STATUS_PENDING;
    public ?string $createdAt = null;

    /**
     * Retourne le libellé du statut.
     */
    public function statusLabel(): string
    {
        return self::label($this->status);
    }

    public static function label(string $status): string
    {
        return [
            'en_attente' => 'En attente',
            'validee' => 'Validée',
            'livree' => 'Livrée',
            'annulee' => 'Annulée'
        ][$status] ?? $status;
    }

    /**
     * Convertit une ligne SQL en objet CommandeModel.
     */
    public static function fromRow(array $row): self
    {
        $commande = new self();

        $commande->id = isset($row['id'])
            ? (int) $row['id']
            : null;

        $commande->customerName = (string) ($row['client'] ?? '');
        $commande->total = (int) ($row['montant'] ?? 0);
        $commande->status = (string) ($row['statut'] ?? self::STATUS_PENDING);
        $commande->createdAt = $row['date_cmd'] ?? null;

        return $commande;
    }

    /**
     * Liste toutes les commandes.
     */
    public static function lister(): array
    {
        $pdo = Flight::db();

        $stmt = $pdo->query(
            'SELECT * FROM commandes ORDER BY id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Recherche une commande par son ID.
     */
    public static function trouver(int $id): ?array
    {
        $pdo = Flight::db();

        $stmt = $pdo->prepare(
            'SELECT * FROM commandes WHERE id = :id'
        );

        $stmt->execute(['id' => $id]);

        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        return $commande ?: null;
    }

    /**
     * Crée une nouvelle commande.
     * Retourne l'ID de la commande créée.
     */
    public static function creer(array $data): int
    {
        $pdo = Flight::db();

        $stmt = $pdo->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd)
             VALUES (:client, :montant, :statut, :date_cmd)'
        );

        $stmt->execute([
            'client' => $data['client'],
            'montant' => $data['montant'],
            'statut' => $data['statut'] ?? self::STATUS_PENDING,
            'date_cmd' => $data['date_cmd'] ?? date('Y-m-d')
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Modifie une commande.
     * Retourne true si une ligne a été modifiée.
     */
    public static function modifier(int $id, array $data): bool
    {
        $pdo = Flight::db();

        $stmt = $pdo->prepare(
            'UPDATE commandes
             SET client = :client,
                 montant = :montant,
                 statut = :statut,
                 date_cmd = :date_cmd
             WHERE id = :id'
        );

        $stmt->execute([
            'id' => $id,
            'client' => $data['client'],
            'montant' => $data['montant'],
            'statut' => $data['statut'],
            'date_cmd' => $data['date_cmd']
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Supprime une commande.
     */
    public static function supprimer(int $id): bool
    {
        $pdo = Flight::db();

        $stmt = $pdo->prepare(
            'DELETE FROM commandes WHERE id = :id'
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
