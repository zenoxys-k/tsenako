<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Category;
use PDO;

/** Accès SQL à la table `categories`. */
class CategoryRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** @return array<int,array{id:int,name:string}> */
    public function all(): array
    {
        return $this->db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    }

    /** Catégories avec leur nombre de produits (corbeille comprise : la clé étrangère les compte aussi). @return Category[] */
    public function allWithCount(): array
    {
        $rows = $this->db->query(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id ORDER BY c.name'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Category::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Category
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
             FROM categories c WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Category::fromRow($row) : null;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE name = ? AND id != ?');
        $stmt->execute([$name, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(string $name, ?string $description): int
    {
        $stmt = $this->db->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$name, $description]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description): void
    {
        $stmt = $this->db->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$name, $description, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
    }
}
