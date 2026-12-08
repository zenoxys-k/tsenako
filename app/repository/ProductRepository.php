<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Product;
use PDO;

/** Accès SQL à la table `products` (requêtes préparées). */
class ProductRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM products')->fetchColumn();
    }

    /** Une page de produits (pagination SQL : LIMIT / OFFSET). @return Product[] */
    public function findPage(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare('SELECT * FROM products ORDER BY id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?Product
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Product::fromRow($row) : null;
    }

    /** Produits actuellement commandables. @return Product[] */
    public function findAvailable(): array
    {
        $stmt = $this->db->query('SELECT * FROM products WHERE stock > 0 ORDER BY name COLLATE NOCASE');
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Le SKU est-il déjà pris (par un autre produit que $exceptId) ? */
    public function skuExists(string $sku, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM products WHERE sku = ? AND id != ?');
        $stmt->execute([$sku, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(Product $p): int
    {
        $stmt = $this->db->prepare('INSERT INTO products (name, sku, description, price, stock) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$p->name, $p->sku, $p->description, $p->price, $p->stock]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, Product $p): void
    {
        $stmt = $this->db->prepare(
            "UPDATE products SET name = ?, sku = ?, description = ?, price = ?, stock = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $stmt->execute([$p->name, $p->sku, $p->description, $p->price, $p->stock, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }
}
