<?php
declare(strict_types=1);

namespace app\repository;

use app\model\StockMovement;
use PDO;

/** Accès SQL à la table `stock_movements` (journal des variations de stock). */
class StockMovementRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Enregistre une variation. $stockAfter est le stock obtenu APRÈS la variation. */
    public function add(int $productId, string $type, int $quantity, int $stockAfter, ?int $orderId, ?int $userId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO stock_movements (product_id, type, quantity, stock_after, order_id, user_id) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$productId, $type, $quantity, $stockAfter, $orderId, $userId]);
    }

    /** Derniers mouvements d'un produit, du plus récent au plus ancien (une seule requête, avec auteur et type de commande). @return StockMovement[] */
    public function forProduct(int $productId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.name AS user_name, o.type AS order_type
             FROM stock_movements m
             LEFT JOIN users u ON u.id = m.user_id
             LEFT JOIN orders o ON o.id = m.order_id
             WHERE m.product_id = :p
             ORDER BY m.created_at DESC, m.id DESC LIMIT :limit'
        );
        $stmt->bindValue(':p', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([StockMovement::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
