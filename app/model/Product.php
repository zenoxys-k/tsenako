<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `products` : produit, stock, catégorie, propriétaire, suppression logique.
 */
class Product
{
    public const STOCK_OUT = 'out';   // Rupture
    public const STOCK_LOW = 'low';   // Stock faible
    public const STOCK_OK = 'ok';     // Disponible
    public const STOCK_STATUSES = [self::STOCK_OUT, self::STOCK_LOW, self::STOCK_OK];

    public const NAME_MIN = 2;
    public const NAME_MAX = 120;
    public const SKU_MIN = 2;
    public const SKU_MAX = 40;
    public const SKU_PATTERN = '/^[A-Z0-9_-]+$/';
    public const DESCRIPTION_MAX = 1000;
    public const PRICE_MAX = 1000000000;   // Ariary
    public const STOCK_MAX = 1000000;

    public ?int $id = null;
    public string $name = '';
    public string $sku = '';
    public ?string $description = null;
    public int $price = 0;
    public int $stock = 0;
    public int $minStock = 0;
    public int $categoryId = 0;
    public int $ownerId = 0;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;
    public ?string $deletedAt = null;

    /** Champs issus de jointures (absents d'un simple SELECT sur products). */
    public ?string $categoryName = null;
    public ?string $ownerName = null;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id = isset($row['id']) ? (int) $row['id'] : null;
        $p->name = (string) ($row['name'] ?? '');
        $p->sku = (string) ($row['sku'] ?? '');
        $p->description = $row['description'] ?? null;
        $p->price = (int) ($row['price'] ?? 0);
        $p->stock = (int) ($row['stock'] ?? 0);
        $p->minStock = (int) ($row['min_stock'] ?? 0);
        $p->categoryId = (int) ($row['category_id'] ?? 0);
        $p->ownerId = (int) ($row['owner_id'] ?? 0);
        $p->createdAt = $row['created_at'] ?? null;
        $p->updatedAt = $row['updated_at'] ?? null;
        $p->deletedAt = $row['deleted_at'] ?? null;
        $p->categoryName = $row['category_name'] ?? null;
        $p->ownerName = $row['owner_name'] ?? null;
        return $p;
    }

    /** Remplit un produit depuis des données de formulaire (valeurs brutes, à valider ensuite). */
    public static function fromInput(array $input): self
    {
        $p = new self();
        $p->name = trim((string) ($input['name'] ?? ''));
        $p->sku = self::normalizeSku((string) ($input['sku'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $p->description = $description !== '' ? $description : null;
        $p->price = (int) ($input['price'] ?? 0);
        $p->stock = (int) ($input['stock'] ?? 0);
        $p->minStock = (int) ($input['min_stock'] ?? 0);
        $p->categoryId = (int) ($input['category_id'] ?? 0);
        return $p;
    }

    public static function normalizeSku(string $sku): string
    {
        return strtoupper(trim($sku));
    }

    public function stockStatus(): string
    {
        if ($this->stock <= 0) {
            return self::STOCK_OUT;
        }
        return $this->stock <= $this->minStock ? self::STOCK_LOW : self::STOCK_OK;
    }

    public function stockLabel(): string
    {
        switch ($this->stockStatus()) {
            case self::STOCK_OUT:
                return 'Rupture';
            case self::STOCK_LOW:
                return 'Stock faible';
            default:
                return 'Disponible';
        }
    }

    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }

    public function isOwnedBy(User $user): bool
    {
        return $user->id !== null && $this->ownerId === $user->id;
    }

    /** Droit de modification : propriétaire ou administrateur. */
    public function isEditableBy(User $user): bool
    {
        return $user->isAdmin() || $this->isOwnedBy($user);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            'price' => $this->price,
            'stock' => $this->stock,
            'min_stock' => $this->minStock,
            'category_id' => $this->categoryId,
            'category_name' => $this->categoryName,
            'owner_id' => $this->ownerId,
            'owner_name' => $this->ownerName,
            'stock_status' => $this->stockStatus(),
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
        ];
    }
}