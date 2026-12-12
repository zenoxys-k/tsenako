<?php
/**
 * Mise à niveau d'une base existante (schema.sql ne rajoute pas de colonnes aux tables déjà créées).
 * Sans effet si la base est à jour ; aucune donnée n'est effacée.
 */
declare(strict_types=1);

return static function (PDO $pdo): array {
    $added = [];
    $definitions = [
        'categories' => ['deleted_at' => 'TEXT'],
        'users' => [
            'pending_email' => 'TEXT',
            'language' => "TEXT NOT NULL DEFAULT 'fr'",
            'notifications' => 'INTEGER NOT NULL DEFAULT 1',
        ],
    ];
    $columnsByTable = [];
    $originalColumnsByTable = [];
    foreach ($definitions as $table => $columnsToAdd) {
        $columns = array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC), 'name');
        $originalColumnsByTable[$table] = $columns;
        $columnsByTable[$table] = $columns;
        foreach ($columnsToAdd as $column => $definition) {
            if ($columns && !in_array($column, $columns, true)) {
                $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
                $added[] = "$table.$column";
                $columns[] = $column;
            }
        }
        $columnsByTable[$table] = $columns;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS user_preferences (
        user_id INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
        language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
        notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
        updated_at TEXT NOT NULL DEFAULT (datetime('now'))
    )");

    // Reprend les valeurs déjà stockées dans les anciennes colonnes de users.
    $userColumns = $columnsByTable['users'] ?? [];
    $originalUserColumns = $originalColumnsByTable['users'] ?? [];
    $language = in_array('language', $userColumns, true) ? 'language' : "'fr'";
    $notifications = in_array('notifications', $originalUserColumns, true)
        ? 'notifications'
        : (in_array('notifications_enabled', $originalUserColumns, true) ? 'notifications_enabled' : 'notifications');
    $updatedAt = in_array('updated_at', $userColumns, true) ? 'COALESCE(updated_at, datetime(\'now\'))' : "datetime('now')";
    $pdo->exec("INSERT OR IGNORE INTO user_preferences (user_id, language, notifications_enabled, updated_at)
        SELECT id,
            CASE WHEN $language IN ('fr', 'en') THEN $language ELSE 'fr' END,
            CASE WHEN CAST($notifications AS INTEGER) IN (0, 1) THEN CAST($notifications AS INTEGER) ELSE 1 END,
            $updatedAt
        FROM users");

    $pdo->exec("CREATE TRIGGER IF NOT EXISTS trg_users_default_preferences
        AFTER INSERT ON users
        BEGIN
            INSERT OR IGNORE INTO user_preferences (user_id, language, notifications_enabled)
            VALUES (
                NEW.id,
                CASE WHEN NEW.language IN ('fr', 'en') THEN NEW.language ELSE 'fr' END,
                CASE WHEN NEW.notifications IN (0, 1) THEN NEW.notifications ELSE 1 END
            );
        END");

    return $added;
};
