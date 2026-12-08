<?php
declare(strict_types=1);

namespace app\model;

/** Ligne d'une commande (table historique `orderLine`). */
class OrderLine
{
    public ?int $id = null;
    public int $orderId = 0;
    public int $productId = 0;
    public string $productName = '';
    public int $quantity = 0;
    public int $unitPrice = 0;
    public int $subtotal = 0;

    public static function fromRow(array $row): self
    {
        $line = new self();
        $line->id = isset($row['id']) ? (int) $row['id'] : null;
        $line->orderId = (int) ($row['order_id'] ?? 0);
        $line->productId = (int) ($row['product_id'] ?? 0);
        $line->productName = (string) ($row['product_name'] ?? '');
        $line->quantity = (int) ($row['quantity'] ?? 0);
        $line->unitPrice = (int) ($row['unit_price'] ?? 0);
        $line->subtotal = (int) ($row['subtotal'] ?? $line->quantity * $line->unitPrice);
        return $line;
    }
}
