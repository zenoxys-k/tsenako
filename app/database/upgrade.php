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

    // Étapes 3 et 4 : nouvelles tables. Le schéma complet est dans schema.sql ; on ne recrée ici que ce qui manque.
    $tables = array_column($pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_ASSOC), 'name');
    if ($tables && !in_array('user_preferences', $tables, true)) {
        $pdo->exec(
            "CREATE TABLE user_preferences (
                user_id INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
                language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
                notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
                updated_at TEXT NOT NULL DEFAULT (datetime ('now'))
            )"
        );
        // Anciennes bases : la langue et les notifications étaient des colonnes de `users`. On les reprend.
        $userColumns = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC), 'name');
        if (in_array('language', $userColumns, true) && in_array('notifications', $userColumns, true)) {
            $pdo->exec(
                "INSERT OR IGNORE INTO user_preferences (user_id, language, notifications_enabled)
                 SELECT id, CASE WHEN language IN ('fr', 'en') THEN language ELSE 'fr' END, CASE WHEN notifications = 0 THEN 0 ELSE 1 END
                 FROM users"
            );
        }
        $added[] = 'table user_preferences';
    }
    if ($tables && !in_array('processed_requests', $tables, true)) {
        $pdo->exec(
            "CREATE TABLE processed_requests (
                request_id TEXT PRIMARY KEY,
                user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
                path TEXT NOT NULL,
                result_url TEXT,
                claimed_at TEXT NOT NULL DEFAULT (datetime ('now'))
            )"
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_processed_requests_date ON processed_requests (claimed_at)');
        $added[] = 'table processed_requests';
    }

    $commandesSchema = $pdo->query(
        "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'commandes'"
    )->fetchColumn();
    if (is_string($commandesSchema) && strpos($commandesSchema, "'payee'") === false) {
        $pdo->beginTransaction();
        try {
            $pdo->exec('DROP TABLE IF EXISTS commandes_new');
            $pdo->exec(
                "CREATE TABLE commandes_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    client TEXT NOT NULL,
                    montant INTEGER NOT NULL,
                    statut TEXT NOT NULL DEFAULT 'en_attente'
                        CHECK (statut IN ('en_attente', 'validee', 'livree', 'annulee', 'payee')),
                    date_cmd TEXT NOT NULL DEFAULT (date('now'))
                )"
            );
            $pdo->exec(
                'INSERT INTO commandes_new (id, client, montant, statut, date_cmd)
                 SELECT id, client, montant, statut, date_cmd FROM commandes'
            );
            $pdo->exec('DROP TABLE commandes');
            $pdo->exec('ALTER TABLE commandes_new RENAME TO commandes');
            $pdo->commit();
            $added[] = 'commandes.statut.payee';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    return $added;
};
