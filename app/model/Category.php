<?php
declare(strict_types=1);

namespace app\model;

class Category
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 80;
    public const DESCRIPTION_MAX = 500;
    public ?int $id = null;
    public string $name = '';
    public ?string $description = null;
    public int $productCount = 0;
    public static function fromRow(array $r): self
    {
        $c = new self();
        $c->id = (int) $r['id'];
        $c->name = (string) $r['name'];
        $c->description = $r['description'] ?? null;
        $c->productCount = (int) ($r['product_count'] ?? 0);
        return $c;
    }
    public function isDeletable(): bool { return $this->productCount === 0; }
}
