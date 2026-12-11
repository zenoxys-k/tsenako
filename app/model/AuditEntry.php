<?php
declare(strict_types=1);

namespace app\model;

class AuditEntry
{
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';
    public const ACTION_RESTORE = 'restore';
    public const ACTION_PURGE = 'purge';
    public const ENTITY_PRODUCT = 'product';
    public const ENTITY_CATEGORY = 'category';
    public const ENTITY_CUSTOMER = 'customer';
    public ?int $userId = null;
    public string $action = '';
    public string $entity = '';
    public int $entityId = 0;
    public ?string $details = null;
    public ?string $userName = null;
    public ?string $createdAt = null;
    public static function make(?int $userId, string $action, string $entity, int $entityId, ?string $details = null): self
    {
        $e = new self();
        [$e->userId, $e->action, $e->entity, $e->entityId, $e->details] = [$userId, $action, $entity, $entityId, $details];
        return $e;
    }
    public static function fromRow(array $r): self
    {
        $e = self::make(isset($r['user_id']) ? (int) $r['user_id'] : null, $r['action'], $r['entity'], (int) $r['entity_id'], $r['details']);
        $e->userName = $r['user_name'] ?? null;
        $e->createdAt = $r['created_at'] ?? null;
        return $e;
    }
    public function actionLabel(): string
    {
        return ['create' => 'Création', 'update' => 'Modification', 'delete' => 'Mise à la corbeille', 'restore' => 'Restauration', 'purge' => 'Suppression définitive'][$this->action] ?? $this->action;
    }
}
