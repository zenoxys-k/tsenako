<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `categories` : catégories uniques du catalogue.
 */
class Category
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 60;
    public const DESCRIPTION_MAX = 255;

    public ?int $id = null;
    public string $name = '';
    public ?string $description = null;
    public ?string $createdAt = null;

    /** Champ calculé par jointure (COUNT), absent d'un simple SELECT. */
    public ?int $productCount = null;

    public ?int $activeCount = null;
    public ?string $deletedAt = null;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id = isset($row['id']) ? (int) $row['id'] : null;
        $c->name = (string) ($row['name'] ?? '');
        $c->description = $row['description'] ?? null;
        $c->createdAt = $row['created_at'] ?? null;
        $c->productCount = isset($row['product_count']) ? (int) $row['product_count'] : null;
        $c->activeCount = isset($row['active_count']) ? (int) $row['active_count'] : null;
        $c->deletedAt = $row['deleted_at'] ?? null;
        return $c;
    }

    public function isDeletable(): bool
    {
        return $this->productCount === 0;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'created_at' => $this->createdAt,
            'product_count' => $this->productCount,
        ];
    }
}