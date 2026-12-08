<?php
declare(strict_types=1);

namespace app\model;

class StockMovement
{
    public const INITIAL = 'initial';
    public const ADJUSTMENT = 'adjustment';
    public int $quantity = 0;
    public int $stockAfter = 0;
    public string $type = '';
    public ?string $userName = null;
    public ?string $createdAt = null;
    public static function fromRow(array $r): self
    {
        $m = new self();
        $m->type = (string) $r['type'];
        $m->quantity = (int) $r['quantity'];
        $m->stockAfter = (int) $r['stock_after'];
        $m->userName = $r['user_name'] ?? null;
        $m->createdAt = $r['created_at'] ?? null;
        return $m;
    }
    public function label(): string { return ['initial' => 'Stock initial', 'sale' => 'Commande', 'cancel' => 'Annulation'][$this->type] ?? 'Correction'; }
    public function orderUrl(): ?string { return null; }
}
