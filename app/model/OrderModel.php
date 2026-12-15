<?php
declare(strict_types=1);

namespace app\model;

/** Table `orders`. */
class OrderModel
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_VALIDATED, self::STATUS_DELIVERED, self::STATUS_CANCELLED];

    /** Une commande validée, pas encore livrée, est « en retard » après ce nombre de jours (depuis sa création). */
    public const LATE_AFTER_DAYS = 3;

    public ?int $id = null;
    public int $userId = 0;
    public int $total = 0;
    public string $status = self::STATUS_DRAFT;
    public ?string $createdAt = null;
    public string $customerName = '';

    public function statusLabel(): string
    {
        return self::label($this->status);
    }

    public static function label(string $status): string
    {
        return ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'][$status] ?? $status;
    }

    public static function fromRow(array $row): self
    {
        $order = new self();
        $order->id = isset($row['id']) ? (int) $row['id'] : null;
        $order->userId = (int) ($row['user_id'] ?? 0);
        $order->total = (int) ($row['total'] ?? 0);
        $order->status = (string) ($row['status'] ?? self::STATUS_DRAFT);
        $order->createdAt = $row['created_at'] ?? null;
        return $order;
    }
}
