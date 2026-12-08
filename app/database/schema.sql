-- =====================================================================
--  SCHEMA SQLITE3 - Tsenako
--  Exécution :  php app/database/init_db.php          (crée / complète)
--               php app/database/init_db.php --fresh  (repart de zéro)
-- =====================================================================

-- Utilisateurs : inscription et connexion.
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,                                          -- jamais de mot de passe en clair
    role          TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')),  -- attribué côté serveur
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Produits du magasin.
CREATE TABLE IF NOT EXISTS products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    sku         TEXT NOT NULL UNIQUE COLLATE NOCASE,                      -- référence unique
    description TEXT,
    price       INTEGER NOT NULL DEFAULT 0 CHECK (price >= 0),           -- en Ariary
    stock       INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Commandes / Achats
CREATE TABLE IF NOT EXISTS orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL,
    total       INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    status      TEXT NOT NULL DEFAULT 'draft'
                CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),

    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Lignes de commande
CREATE TABLE IF NOT EXISTS orderLine (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL,
    product_id  INTEGER NOT NULL,
    quantity    INTEGER NOT NULL CHECK (quantity > 0),
    unit_price  INTEGER NOT NULL CHECK (unit_price >= 0),

    -- Prix total de cette ligne au moment de l'achat
    subtotal    INTEGER GENERATED ALWAYS AS (quantity * unit_price) STORED,

    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);
