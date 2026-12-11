<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Customer;
use PDO;

/** Accès SQL à la table `customers`. $ownerId null = tous les clients (administrateur). */
class CustomerRepository
{
    private const SELECT = 'SELECT c.*, u.name AS owner_name,
            (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count
        FROM customers c JOIN users u ON u.id = c.owner_id';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** @return Customer[] */
    public function search(?int $ownerId, string $q = ''): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($ownerId !== null) {
            $where[] = 'c.owner_id = ?';
            $params[] = $ownerId;
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = "(c.name LIKE ? ESCAPE '\\' OR c.email LIKE ? ESCAPE '\\' OR c.phone LIKE ? ESCAPE '\\')";
            array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY c.name COLLATE NOCASE, c.id');
        $stmt->execute($params);
        return array_map([Customer::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?Customer
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE c.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Customer::fromRow($row) : null;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM customers WHERE email = ? AND id != ?');
        $stmt->execute([$email, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(string $name, ?string $email, ?string $phone, int $ownerId): int
    {
        $stmt = $this->db->prepare('INSERT INTO customers (name, email, phone, owner_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone, $ownerId]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, ?string $email, ?string $phone): void
    {
        $stmt = $this->db->prepare('UPDATE customers SET name = ?, email = ?, phone = ? WHERE id = ?');
        $stmt->execute([$name, $email, $phone, $id]);
    }

    /** Suppression définitive. La clé étrangère RESTRICT refuse si une commande utilise encore le client. */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM customers WHERE id = ?');
        $stmt->execute([$id]);
    }
}
