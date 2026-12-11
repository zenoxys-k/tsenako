<?php
/**
 * Mise à niveau d'une base existante (schema.sql ne rajoute pas de colonnes aux tables déjà créées).
 * Sans effet si la base est à jour ; aucune donnée n'est effacée.
 */
declare(strict_types=1);

return static function (PDO $pdo): array {
    $added = [];
    foreach (['categories' => 'deleted_at', 'users' => 'pending_email'] as $table => $column) {
        $columns = array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC), 'name');
        if ($columns && !in_array($column, $columns, true)) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $column TEXT");
            $added[] = "$table.$column";
        }
    }
    return $added;
};
