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
        return $this->db->query('SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM categories WHERE deleted_at IS NULL')->fetchColumn();
    }

    /**
     * Catégories actives. product_count compte la corbeille (la clé étrangère aussi) et sert à bloquer
     * la suppression ; active_count ne compte que les produits actifs et sert à l'affichage.
     * @return Category[]
     */
    public function allWithCount(): array
    {
        $rows = $this->db->query(
            'SELECT c.*, COUNT(p.id) AS product_count,
                    COUNT(CASE WHEN p.deleted_at IS NULL THEN p.id END) AS active_count
             FROM categories c LEFT JOIN products p ON p.category_id = c.id
             WHERE c.deleted_at IS NULL
             GROUP BY c.id ORDER BY c.name'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Category::class, 'fromRow'], $rows);
    }

    /** @return Category[] Catégories dans la corbeille, de la plus récemment supprimée à la plus ancienne. */
    public function allTrashed(): array
    {
        $rows = $this->db->query('SELECT * FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Category::class, 'fromRow'], $rows);
    }

    /** $trashed = false : une catégorie active ; true : une catégorie de la corbeille. */
    public function find(int $id, bool $trashed = false): ?Category
    {
        $state = $trashed ? 'IS NOT NULL' : 'IS NULL';
        $stmt = $this->db->prepare(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
             FROM categories c WHERE c.id = ? AND c.deleted_at ' . $state
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Category::fromRow($row) : null;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE name = ? AND id != ?');
        $stmt->execute([$name, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    /** Le nom est-il celui d'une catégorie de la corbeille ? (un nom reste réservé tant qu'elle y est) */
    public function nameInTrash(string $name): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE name = ? AND deleted_at IS NOT NULL');
        $stmt->execute([$name]);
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

    /** Suppression logique : la ligne reste en base avec une date dans deleted_at. */
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE categories SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
    }

    public function restore(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE categories SET deleted_at = NULL WHERE id = ?');
        $stmt->execute([$id]);
    }

    /** Suppression définitive : uniquement pour une catégorie déjà dans la corbeille. */
    public function purge(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = ? AND deleted_at IS NOT NULL');
        $stmt->execute([$id]);
    }
}
