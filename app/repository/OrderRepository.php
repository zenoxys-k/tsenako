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

    public function find(int $id): ?Order
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Order::fromRow($row) : null;
    }

    public function findForUser(int $id, int $userId): ?Order
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Order::fromRow($row) : null;
    }

    public function findWithCustomer(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT o.*, u.name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? ['order' => Order::fromRow($row), 'customerName' => $row['customer_name'], 'customerEmail' => $row['customer_email']] : null;
    }

    public function addLine(int $orderId, int $userId, int $productId, int $quantity): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT price, stock FROM products WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$product || (int) $product['stock'] < $quantity) throw new \DomainException('Produit indisponible ou stock insuffisant.');
            $stmt = $this->db->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'draft'");
            $stmt->execute([$orderId, $userId]);
            if (!$stmt->fetchColumn()) throw new \DomainException('Seule une commande en brouillon peut être modifiée.');
            $stmt = $this->db->prepare('INSERT INTO orderLine (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            $stmt->execute([$orderId, $productId, $quantity, (int) $product['price']]);
            $this->moveStock($productId, -$quantity, 'sale', $orderId, $userId);
            $stmt = $this->db->prepare('UPDATE orders SET total = (SELECT COALESCE(SUM(quantity * unit_price), 0) FROM orderLine WHERE order_id = ?) WHERE id = ?');
            $stmt->execute([$orderId, $orderId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Change le statut seulement s'il n'a pas bougé ; une annulation remet le stock. */
    public function updateStatus(int $id, int $userId, string $from, string $to): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND user_id = ? AND status = ?');
            $stmt->execute([$to, $id, $userId, $from]);
            $changed = $stmt->rowCount() === 1;
            if ($changed) {
                $this->recordStatus($id, $from, $to, $userId);
            }
            if ($changed && $to === Order::STATUS_CANCELLED) {
                foreach ($this->findLines($id) as $line) {
                    $this->moveStock($line->productId, $line->quantity, 'cancel', $id, $userId);
                }
            }
            $this->db->commit();
            return $changed;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** À appeler dans la même transaction que le changement : les deux réussissent ou échouent ensemble. */
    private function recordStatus(int $orderId, ?string $from, string $to, int $userId): void
    {
        $stmt = $this->db->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, user_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$orderId, $from, $to, $userId]);
    }

    /** Historique d'une commande, du plus ancien au plus récent. */
    public function statusHistory(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.old_status, h.new_status, h.changed_at, u.name AS user_name
             FROM order_status_history h LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = ? ORDER BY h.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function moveStock(int $productId, int $delta, string $type, int $orderId, int $userId): void
    {
        $stmt = $this->db->prepare("UPDATE products SET stock = stock + ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$delta, $productId]);
        $stmt = $this->db->prepare('INSERT INTO stock_movements (product_id, type, quantity, stock_after, order_id, user_id)
            SELECT id, ?, ?, stock, ?, ? FROM products WHERE id = ?');
        $stmt->execute([$type, $delta, $orderId, $userId, $productId]);
    }

    /** @return Order[] */
    public function findAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$userId]);
        return array_map([Order::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC');
        return array_map(static function (array $row): Order {
            $order = Order::fromRow($row);
            $order->customerName = (string) $row['customer_name'];
            return $order;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Filtre unique, partagé par la liste et le tableau de bord. $userId null = toutes les commandes. */
    private function where(?int $userId, array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($userId !== null) { $where[] = 'o.user_id = ?'; $params[] = $userId; }
        if (!empty($filters['du'])) { $where[] = 'date(o.created_at) >= ?'; $params[] = $filters['du']; }
        if (!empty($filters['au'])) { $where[] = 'date(o.created_at) <= ?'; $params[] = $filters['au']; }
        if (!empty($filters['statut'])) {
            // « ca » = commandes qui comptent dans le chiffre d'affaires
            $statuses = $filters['statut'] === 'ca' ? [Order::STATUS_VALIDATED, Order::STATUS_DELIVERED] : [$filters['statut']];
            $where[] = 'o.status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
            array_push($params, ...$statuses);
        }
        if (!empty($filters['retard'])) {
            // « en retard » : validée (donc ni brouillon, ni livrée, ni annulée) et créée il y a plus de N jours.
            $where[] = "o.status = 'validated' AND o.created_at < datetime('now', ?)";
            $params[] = '-' . Order::LATE_AFTER_DAYS . ' days';
        }
        return [implode(' AND ', $where), $params];
    }

    /** Nombre de commandes d'un filtre, compté par la base (COUNT) : mêmes conditions que la liste. */
    public function count(?int $userId, array $filters): int
    {
        [$where, $params] = $this->where($userId, $filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Colonnes triables : clé de l'adresse => expression SQL (liste blanche, jamais la saisie brute). */
    public const SORTS = [
        'id' => 'o.id',
        'client' => 'u.name COLLATE NOCASE',
        'date' => 'o.created_at',
        'statut' => 'o.status',
        'total' => 'o.total',
    ];

    /**
     * Le tri porte sur TOUTE la liste filtrée.
     * @param array{tri?:string,sens?:string} $sort
     * @return Order[]
     */
    public function search(?int $userId, array $filters, array $sort = []): array
    {
        [$where, $params] = $this->where($userId, $filters);
        $column = self::SORTS[$sort['tri'] ?? 'id'] ?? self::SORTS['id'];
        $direction = ($sort['sens'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $stmt = $this->db->prepare("SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.user_id WHERE $where ORDER BY $column $direction, o.id DESC");
        $stmt->execute($params);
        return array_map(static function (array $row): Order {
            $order = Order::fromRow($row);
            $order->customerName = (string) $row['customer_name'];
            return $order;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Nombre et montant par jour : ['2026-12-09' => ['nb' => 2, 'total' => 5000]]. */
    public function daily(?int $userId, array $filters): array
    {
        [$where, $params] = $this->where($userId, $filters);
        $stmt = $this->db->prepare("SELECT date(o.created_at) AS jour, COUNT(*) AS nb, SUM(o.total) AS total FROM orders o WHERE $where GROUP BY jour");
        $stmt->execute($params);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'jour');
    }

    public function createDraft(int $userId): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, 0, 'draft')");
            $stmt->execute([$userId]);
            $id = (int) $this->db->lastInsertId();
            $this->recordStatus($id, null, Order::STATUS_DRAFT, $userId);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function cancelAsManager(int $id, int $managerId): bool
    {
        $this->db->beginTransaction();
        try {
            // L'ancien statut est lu avant la mise à jour, qui vérifie qu'il n'a pas changé entre-temps.
            $from = $this->find($id)?->status;
            $stmt = $this->db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = ? AND status IN ('draft', 'validated')");
            $stmt->execute([$id, $from]);
            if ($stmt->rowCount()) {
                $this->recordStatus($id, $from, Order::STATUS_CANCELLED, $managerId);
                foreach ($this->findLines($id) as $line) $this->moveStock($line->productId, $line->quantity, 'cancel', $id, $managerId);
            }
            $this->db->commit();
            return $stmt->rowCount() === 1;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Crée une commande multi-lignes et réserve tous les stocks atomiquement. */
    public function createForLines(int $userId, array $lines): int
    {
        $this->db->beginTransaction();
        try {
            $products = [];
            $total = 0;
            $findProduct = $this->db->prepare('SELECT price, stock FROM products WHERE id = ? AND deleted_at IS NULL');
            foreach ($lines as $productId => $quantity) {
                $findProduct->execute([$productId]);
                $product = $findProduct->fetch(PDO::FETCH_ASSOC);
                if (!$product || (int) $product['stock'] < $quantity) {
                    throw new \app\utils\ValidationException(['qty_' . $productId => $product
                        ? 'Stock insuffisant (disponible : ' . $product['stock'] . ').'
                        : 'Ce produit n’est plus disponible.']);
                }
                $products[$productId] = ['price' => (int) $product['price'], 'quantity' => $quantity];
                $total += (int) $product['price'] * $quantity;
            }
            $stmt = $this->db->prepare('INSERT INTO orders (user_id, total) VALUES (?, ?)');
            $stmt->execute([$userId, $total]);
            $orderId = (int) $this->db->lastInsertId();
            $this->recordStatus($orderId, null, Order::STATUS_DRAFT, $userId);

            $insertLine = $this->db->prepare('INSERT INTO orderLine (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            foreach ($products as $productId => $product) {
                $insertLine->execute([$orderId, $productId, $product['quantity'], $product['price']]);
                // La contrainte CHECK (stock >= 0) annule tout si le stock ne suffit plus.
                $this->moveStock($productId, -$product['quantity'], 'sale', $orderId, $userId);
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
