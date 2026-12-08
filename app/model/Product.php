<?php
declare(strict_types=1);

namespace app\model;

/** Table `products`. */
class Product
{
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
    public ?string $createdAt = null;
    public ?string $updatedAt = null;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id = isset($row['id']) ? (int) $row['id'] : null;
        $p->name = (string) ($row['name'] ?? '');
        $p->sku = (string) ($row['sku'] ?? '');
        $p->description = $row['description'] ?? null;
        $p->price = (int) ($row['price'] ?? 0);
        $p->stock = (int) ($row['stock'] ?? 0);
        $p->createdAt = $row['created_at'] ?? null;
        $p->updatedAt = $row['updated_at'] ?? null;
        return $p;
    }

    /** Remplit un produit depuis les données d'un formulaire (à valider avant). */
    public static function fromInput(array $input): self
    {
        $p = new self();
        $p->name = trim((string) ($input['name'] ?? ''));
        $p->sku = self::normalizeSku((string) ($input['sku'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $p->description = $description !== '' ? $description : null;
        $p->price = (int) ($input['price'] ?? 0);
        $p->stock = (int) ($input['stock'] ?? 0);
        return $p;
    }

    public static function normalizeSku(string $sku): string
    {
        return strtoupper(trim($sku));
    }
}
