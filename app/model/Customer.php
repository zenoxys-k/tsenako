<?php
declare(strict_types=1);

namespace app\model;

/** Table `customers` : un client pour lequel on passe des commandes. */
class Customer
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 120;
    public const EMAIL_MAX = 190;
    public const PHONE_MAX = 30;

    public ?int $id = null;
    public string $name = '';
    public ?string $email = null;
    public ?string $phone = null;
    public int $ownerId = 0;
    public ?string $createdAt = null;

    /** Champs calculés par jointure, absents d'un simple SELECT. */
    public string $ownerName = '';
    public int $orderCount = 0;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id = isset($row['id']) ? (int) $row['id'] : null;
        $c->name = (string) ($row['name'] ?? '');
        $c->email = $row['email'] ?? null;
        $c->phone = $row['phone'] ?? null;
        $c->ownerId = (int) ($row['owner_id'] ?? 0);
        $c->createdAt = $row['created_at'] ?? null;
        $c->ownerName = (string) ($row['owner_name'] ?? '');
        $c->orderCount = (int) ($row['order_count'] ?? 0);
        return $c;
    }

    /** Un client qui a des commandes ne peut pas être supprimé : les commandes ne sont jamais effacées. */
    public function isDeletable(): bool
    {
        return $this->orderCount === 0;
    }
}
