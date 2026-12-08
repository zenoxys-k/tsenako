<?php
declare(strict_types=1);

namespace app\repository;

use app\model\Product;
use app\model\ProductFilter;
use PDO;

/** Accès SQL à la table `products`. Les produits supprimés (deleted_at) sont ignorés. */
class ProductRepository
{
    private PDO $db;

    /** Requête de base : produit + nom de la catégorie + nom du propriétaire (une seule requête, pas de N+1). */
    private const SELECT = 'SELECT p.*, c.name AS category_name, u.name AS owner_name
                            FROM products p
                            JOIN categories c ON c.id = p.category_id
                            JOIN users u ON u.id = p.owner_id';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countActive(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')->fetchColumn();
    }

    /** Une page de produits actifs (pagination SQL : LIMIT / OFFSET). @return Product[] */
    public function findPage(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE p.deleted_at IS NULL ORDER BY p.created_at DESC, p.id DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Condition WHERE d'un filtre. Les valeurs passent toujours par des paramètres liés. */
    private function where(ProductFilter $f, array &$params): string
    {
        $where = [$f->isTrash() ? 'p.deleted_at IS NOT NULL' : 'p.deleted_at IS NULL'];

        if ($f->search !== '') {
            $where[] = "(p.name LIKE :q ESCAPE '\\' OR p.sku LIKE :q ESCAPE '\\' OR c.name LIKE :q ESCAPE '\\')";
            $params[':q'] = '%' . addcslashes($f->search, '%_\\') . '%';
        }
        if ($f->categoryId !== null) {
            $where[] = 'p.category_id = :category';
            $params[':category'] = $f->categoryId;
        }
        if ($f->ownerId !== null) {
            $where[] = 'p.owner_id = :owner';
            $params[':owner'] = $f->ownerId;
        }
        switch ($f->stockStatus) {
            case Product::STOCK_OUT:
                $where[] = 'p.stock <= 0';
                break;
            case Product::STOCK_LOW:
                $where[] = 'p.stock > 0 AND p.stock <= p.min_stock';
                break;
            case Product::STOCK_OK:
                $where[] = 'p.stock > p.min_stock';
                break;
            case ProductFilter::STOCK_ALERT:
                $where[] = 'p.stock <= p.min_stock';
                break;
        }
        return ' WHERE ' . implode(' AND ', $where);
    }

    private function bind(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    /** Nombre de produits correspondant au filtre (pour la pagination). */
    public function countFiltered(ProductFilter $f): int
    {
        $params = [];
        $sql = 'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id' . $this->where($f, $params);
        $stmt = $this->db->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Une page de produits : filtre + tri sur TOUTE la liste + pagination SQL. @return Product[] */
    public function findFiltered(ProductFilter $f): array
    {
        $params = [];
        // La colonne et le sens du tri viennent d'une liste blanche (ProductFilter::SORTABLE), jamais de l'URL.
        $sql = self::SELECT . $this->where($f, $params)
            . ' ORDER BY ' . $f->sortColumn() . ' ' . $f->sortDirection() . ', p.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', $f->perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $f->offset(), PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Produits actifs en rupture ou en stock faible ($ownerId null = tous). */
    public function countAlerts(?int $ownerId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND stock <= min_stock AND (:o IS NULL OR owner_id = :o)');
        $stmt->bindValue(':o', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function findActive(int $id): ?Product
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id = ? AND p.deleted_at IS NULL');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Product::fromRow($row) : null;
    }

    /** Produits actuellement commandables. @return Product[] */
    public function findAvailable(): array
    {
        $stmt = $this->db->query('SELECT * FROM products WHERE stock > 0 AND deleted_at IS NULL ORDER BY name COLLATE NOCASE');
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Produits actifs proposés dans les formulaires de vente et d'achat ($ownerId null = tous), par nom. @return Product[] */
    public function findSelectable(?int $ownerId, int $limit): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE p.deleted_at IS NULL AND (:o IS NULL OR p.owner_id = :o) ORDER BY p.name COLLATE NOCASE, p.id LIMIT :limit'
        );
        $stmt->bindValue(':o', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Produits actifs correspondant à ces identifiants, en UNE requête. @return array<int,Product> indexés par id */
    public function findActiveByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.deleted_at IS NULL AND p.id IN (' . $marks . ')');
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $p = Product::fromRow($row);
            $out[(int) $p->id] = $p;
        }
        return $out;
    }

    /**
     * Retire $quantity du stock, seulement s'il y en a assez. Renvoie false sinon.
     * La vérification et la baisse sont UNE seule instruction : impossible de vendre ce qu'on n'a pas.
     * $activeOnly = false : accepte aussi un produit en corbeille (annulation d'un achat).
     */
    public function decrementStock(int $id, int $quantity, bool $activeOnly = true): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE products SET stock = stock - :q, updated_at = datetime('now')
             WHERE id = :id AND stock >= :q" . ($activeOnly ? ' AND deleted_at IS NULL' : '')
        );
        $stmt->bindValue(':q', $quantity, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    /** Ajoute $quantity au stock (aussi pour un produit en corbeille : le stock doit revenir). */
    public function incrementStock(int $id, int $quantity): void
    {
        $stmt = $this->db->prepare("UPDATE products SET stock = stock + ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$quantity, $id]);
    }

    /** Stock actuel d'un produit (0 si le produit n'existe pas). */
    public function stockOf(int $id): int
    {
        $stmt = $this->db->prepare('SELECT stock FROM products WHERE id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    /** Le SKU est-il déjà pris ? (on ignore le produit en cours de modification) */
    public function skuExists(string $sku, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM products WHERE sku = ? AND id != ?');
        $stmt->execute([$sku, $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(Product $p, int $ownerId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, sku, description, price, stock, min_stock, category_id, owner_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$p->name, $p->sku, $p->description, $p->price, $p->stock, $p->minStock, $p->categoryId, $ownerId]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, Product $p): void
    {
        $stmt = $this->db->prepare(
            "UPDATE products
             SET name = ?, sku = ?, description = ?, price = ?, stock = ?, min_stock = ?, category_id = ?,
                 updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$p->name, $p->sku, $p->description, $p->price, $p->stock, $p->minStock, $p->categoryId, $id]);
    }

    /** Suppression logique : le produit reste en base avec une date dans deleted_at. */
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE products SET deleted_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$id]);
    }

    /** Un produit, supprimé ou non (pour la corbeille : restauration, purge). */
    public function findAny(int $id): ?Product
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Product::fromRow($row) : null;
    }

    /** Nombre de produits dans la corbeille ($ownerId null = corbeille de tous). */
    public function countTrash(?int $ownerId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL AND (:o IS NULL OR owner_id = :o)');
        $stmt->bindValue(':o', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Une page de la corbeille, du plus récemment supprimé au plus ancien. @return Product[] */
    public function findTrashPage(?int $ownerId, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE p.deleted_at IS NOT NULL AND (:o IS NULL OR p.owner_id = :o)
             ORDER BY p.deleted_at DESC, p.id DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':o', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function restore(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE products SET deleted_at = NULL, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
    }

    /** Suppression définitive : uniquement pour un produit déjà dans la corbeille. */
    public function purge(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ? AND deleted_at IS NOT NULL');
        $stmt->execute([$id]);
    }

    /**
     * Chiffres du tableau de bord ($ownerId null = tous les produits).
     * @return array{active:int,low:int,out:int,trash:int}
     */
    public function stats(?int $ownerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN deleted_at IS NULL AND stock > 0 AND stock <= min_stock THEN 1 ELSE 0 END), 0) AS low,
                COALESCE(SUM(CASE WHEN deleted_at IS NULL AND stock <= 0 THEN 1 ELSE 0 END), 0) AS out,
                COALESCE(SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS trash
             FROM products WHERE (:o IS NULL OR owner_id = :o)'
        );
        $stmt->bindValue(':o', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return ['active' => (int) $r['active'], 'low' => (int) $r['low'], 'out' => (int) $r['out'], 'trash' => (int) $r['trash']];
    }

    /** Produits actifs en rupture ou en stock faible, les plus urgents d'abord. @return Product[] */
    public function findAlerts(?int $ownerId, int $limit): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE p.deleted_at IS NULL AND p.stock <= p.min_stock AND (:o IS NULL OR p.owner_id = :o)
             ORDER BY p.stock ASC, p.name ASC LIMIT :limit'
        );
        $stmt->bindValue(':o', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Product::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function isOrdered(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM orderLine WHERE product_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }
}
