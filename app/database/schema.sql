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
