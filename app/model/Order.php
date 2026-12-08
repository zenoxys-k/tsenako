<?php
declare(strict_types=1);

namespace app\model;

/** Table `orders`. */
class Order
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    public ?int $id = null;
    public int $userId = 0;
    public int $total = 0;
    public string $status = self::STATUS_PENDING;
    public ?string $createdAt = null;

    public static function fromRow(array $row): self
    {
        $order = new self();
        $order->id = isset($row['id']) ? (int) $row['id'] : null;
        $order->userId = (int) ($row['user_id'] ?? 0);
        $order->total = (int) ($row['total'] ?? 0);
        $order->status = (string) ($row['status'] ?? self::STATUS_PENDING);
        $order->createdAt = $row['created_at'] ?? null;
        return $order;
    }
}
