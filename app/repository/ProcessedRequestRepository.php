<?php
declare(strict_types=1);

namespace app\repository;

use PDO;

/**
 * Anti-doublon : mémorise les identifiants de demande déjà reçus (table `processed_requests`).
 * Un formulaire renvoyé après une coupure porte le même identifiant : on ne le rejoue pas.
 */
class ProcessedRequestRepository
{
    public const NEW = 'new';        // première fois : traiter la demande
    public const DONE = 'done';      // déjà traitée avec succès : ne rien refaire
    public const BUSY = 'busy';      // une autre requête identique est en cours : ne rien refaire
    public const RETRY = 'retry';    // la première tentative n'a pas abouti : on peut traiter
    private const BUSY_SECONDS = 5;
    private const KEEP_DAYS = 2;

    public function __construct(private PDO $db)
    {
    }

    /**
     * Réserve l'identifiant. L'INSERT échoue si l'identifiant existe déjà (clé primaire) :
     * c'est la base qui tranche, même si deux requêtes arrivent en même temps.
     */
    public function claim(string $requestId, ?int $userId, string $path): string
    {
        $this->db->exec("DELETE FROM processed_requests WHERE claimed_at < datetime('now', '-" . self::KEEP_DAYS . " days')");
        $stmt = $this->db->prepare('INSERT OR IGNORE INTO processed_requests (request_id, user_id, path) VALUES (?, ?, ?)');
        $stmt->execute([$requestId, $userId, $path]);
        if ($stmt->rowCount() === 1) {
            return self::NEW;
        }

        $row = $this->find($requestId);
        if ($row !== null && $row['result_url'] !== null) {
            return self::DONE;
        }
        // Pas de résultat : la première tentative a échoué (erreur de saisie…) ou tourne encore.
        $take = $this->db->prepare(
            "UPDATE processed_requests SET claimed_at = datetime('now')
             WHERE request_id = ? AND result_url IS NULL AND claimed_at <= datetime('now', '-" . self::BUSY_SECONDS . " seconds')"
        );
        $take->execute([$requestId]);
        return $take->rowCount() === 1 ? self::RETRY : self::BUSY;
    }

    /** Enregistre l'adresse vers laquelle la demande a redirigé : elle a abouti. */
    public function markDone(string $requestId, string $resultUrl): void
    {
        $stmt = $this->db->prepare('UPDATE processed_requests SET result_url = ? WHERE request_id = ?');
        $stmt->execute([$resultUrl, $requestId]);
    }

    /** @return array{request_id:string,user_id:?int,path:string,result_url:?string}|null */
    public function find(string $requestId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM processed_requests WHERE request_id = ?');
        $stmt->execute([$requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
