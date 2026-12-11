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

    /**
     * Page du journal, du plus récent au plus ancien.
     * @param array{action?:string,user?:int,du?:string,au?:string} $filters
     * @return AuditEntry[]
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($filters);
        $stmt = $this->db->prepare(
            "SELECT a.*, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
             $where ORDER BY a.created_at DESC, a.id DESC LIMIT " . $limit . ' OFFSET ' . $offset
        );
        $stmt->execute($params);
        return array_map(
            static fn (array $r) => AuditEntry::fromRow(['entity_id' => $r['entity_id'] ?? 0] + $r),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function count(array $filters): int
    {
        [$where, $params] = $this->where($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM audit_log a $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Conditions SQL des filtres : les valeurs passent toujours en paramètres. */
    private function where(array $filters): array
    {
        $sql = [];
        $params = [];
        if (isset($filters['action'])) {
            $sql[] = 'a.action = :action';
            $params['action'] = $filters['action'];
        }
        if (isset($filters['user'])) {
            // L'utilisateur est l'auteur de l'action, ou le compte visé (connexion échouée, rôle).
            $sql[] = "(a.user_id = :user OR (a.entity = 'user' AND a.entity_id = :user))";
            $params['user'] = $filters['user'];
        }
        if (isset($filters['du'])) {
            $sql[] = 'date(a.created_at) >= :du';
            $params['du'] = $filters['du'];
        }
        if (isset($filters['au'])) {
            $sql[] = 'date(a.created_at) <= :au';
            $params['au'] = $filters['au'];
        }
        return [$sql ? 'WHERE ' . implode(' AND ', $sql) : '', $params];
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
