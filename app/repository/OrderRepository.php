<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Order;
use app\model\OrderLine;
use PDO;

/** Accès SQL aux commandes et à leurs lignes. */
class OrderRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findForUser(int $id, int $userId): ?Order
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Order::fromRow($row) : null;
    }

    public function updateStatus(int $id, int $userId, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$status, $id, $userId]);
        return $stmt->rowCount() === 1;
    }

    /** @return Order[] */
    public function findAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$userId]);
        return array_map([Order::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Crée une commande multi-lignes et réserve tous les stocks atomiquement. */
    public function createForLines(int $userId, array $lines): int
    {
        $this->db->beginTransaction();
        try {
            $products = [];
            $total = 0;
            $findProduct = $this->db->prepare('SELECT price, stock FROM products WHERE id = ?');
            foreach ($lines as $productId => $quantity) {
                $findProduct->execute([$productId]);
                $product = $findProduct->fetch(PDO::FETCH_ASSOC);
                if (!$product || (int) $product['stock'] < $quantity) {
                    throw new \DomainException('Un produit est indisponible ou son stock est insuffisant.');
                }
                $products[$productId] = ['price' => (int) $product['price'], 'quantity' => $quantity];
                $total += (int) $product['price'] * $quantity;
            }
            $stmt = $this->db->prepare('INSERT INTO orders (user_id, total) VALUES (?, ?)');
            $stmt->execute([$userId, $total]);
            $orderId = (int) $this->db->lastInsertId();

            $insertLine = $this->db->prepare('INSERT INTO orderLine (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            $stmt = $this->db->prepare('UPDATE products SET stock = stock - ?, updated_at = datetime(\'now\') WHERE id = ? AND stock >= ?');
            foreach ($products as $productId => $product) {
                $quantity = $product['quantity'];
                $insertLine->execute([$orderId, $productId, $quantity, $product['price']]);
                $stmt->execute([$quantity, $productId, $quantity]);
                if ($stmt->rowCount() !== 1) {
                    throw new \DomainException('Le stock vient de changer. Réessayez.');
                }
            }

            $this->db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** @return OrderLine[] */
    public function findLines(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT ol.*, p.name AS product_name FROM orderLine ol JOIN products p ON p.id = ol.product_id WHERE ol.order_id = ? ORDER BY ol.id');
        $stmt->execute([$orderId]);
        return array_map([OrderLine::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
