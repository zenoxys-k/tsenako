<?php
/**
 * Mise à niveau d'une base existante (schema.sql ne rajoute pas de colonnes aux tables déjà créées).
 * Sans effet si la base est à jour ; aucune donnée n'est effacée.
 */
declare(strict_types=1);

return static function (PDO $pdo): bool {
    $columns = array_column($pdo->query('PRAGMA table_info(categories)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!$columns || in_array('deleted_at', $columns, true)) {
        return false;
    }
    $pdo->exec('ALTER TABLE categories ADD COLUMN deleted_at TEXT');
    return true;
};
