<?php
declare(strict_types=1);

namespace app\model;

/** Table `orders`. */
class Order
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_VALIDATED, self::STATUS_DELIVERED, self::STATUS_CANCELLED];

    public ?int $id = null;
    public int $userId = 0;
    public ?int $customerId = null;
    public int $total = 0;
    public string $status = self::STATUS_DRAFT;
    public ?string $createdAt = null;
    /** Nom du client (null : commande créée avant l'arrivée des clients). */
    public ?string $customerName = null;
    /** Nom de l'utilisateur qui a créé la commande. */
    public string $sellerName = '';

    public function statusLabel(): string
    {
        return ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'][$this->status] ?? $this->status;
    }

    public static function fromRow(array $row): self
    {
        $order = new self();
        $order->id = isset($row['id']) ? (int) $row['id'] : null;
        $order->userId = (int) ($row['user_id'] ?? 0);
        $order->customerId = isset($row['customer_id']) ? (int) $row['customer_id'] : null;
        $order->customerName = $row['customer_name'] ?? null;
        $order->sellerName = (string) ($row['seller_name'] ?? '');
        $order->total = (int) ($row['total'] ?? 0);
        $order->status = (string) ($row['status'] ?? self::STATUS_DRAFT);
        $order->createdAt = $row['created_at'] ?? null;
        return $order;
    }
}
