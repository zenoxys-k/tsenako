<?php
/**
 * Mise à niveau d'une base existante (schema.sql ne rajoute pas de colonnes aux tables déjà créées).
 * Sans effet si la base est à jour ; aucune donnée n'est effacée.
 * Renvoie true si quelque chose a été ajouté.
 */
declare(strict_types=1);

return static function (PDO $pdo): bool {
    $columns = static fn (string $table): array => array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC), 'name');
    $changed = false;

    // Base pas encore créée : schema.sql s'en charge.
    $categories = $columns('categories');
    if (!$categories) {
        return false;
    }

    if (!in_array('deleted_at', $categories, true)) {
        $pdo->exec('ALTER TABLE categories ADD COLUMN deleted_at TEXT');
        $changed = true;
    }

    // Clients (même définition que schema.sql).
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS customers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT COLLATE NOCASE,
            phone TEXT,
            owner_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
            created_at TEXT NOT NULL DEFAULT (datetime ('now'))
        )"
    );
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_customers_email ON customers (email) WHERE email IS NOT NULL');

    // Les commandes déjà passées gardent customer_id = NULL (elles existaient avant les clients).
    $orders = $columns('orders');
    if ($orders && !in_array('customer_id', $orders, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN customer_id INTEGER REFERENCES customers (id) ON DELETE RESTRICT');
        $changed = true;
    }
    if ($orders) {
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders (customer_id)');
    }

    return $changed;
};
