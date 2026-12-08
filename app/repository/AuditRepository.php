<?php
declare(strict_types=1);

namespace app\repository;

use app\model\AuditEntry;
use PDO;

/** Accès SQL à la table `audit_log` (journal des actions). */
class AuditRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function add(AuditEntry $e): void
    {
        $stmt = $this->db->prepare('INSERT INTO audit_log (user_id, action, entity, entity_id, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$e->userId, $e->action, $e->entity, $e->entityId, $e->details]);
    }

    /** Historique d'un élément (du plus récent au plus ancien), avec le nom de l'auteur. @return AuditEntry[] */
    public function forEntity(string $entity, int $entityId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity = :entity AND a.entity_id = :id ORDER BY a.created_at DESC, a.id DESC LIMIT :limit'
        );
        $stmt->bindValue(':entity', $entity);
        $stmt->bindValue(':id', $entityId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([AuditEntry::class, 'fromRow'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Activité sur les produits depuis $days jours : nombre d'actions par type.
     * @param int|null $userId null = tous les utilisateurs
     * @return array<string,int> ex. ['create' => 3, 'update' => 1]
     */
    public function productActivity(?int $userId, int $days): array
    {
        $stmt = $this->db->prepare(
            "SELECT action, COUNT(*) AS n FROM audit_log
             WHERE entity = 'product' AND created_at >= datetime('now', :since) AND (:u IS NULL OR user_id = :u)
             GROUP BY action"
        );
        $stmt->bindValue(':since', '-' . $days . ' days');
        $stmt->bindValue(':u', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[$row['action']] = (int) $row['n'];
        }
        return $out;
    }
}
