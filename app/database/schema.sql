-- =====================================================================
--  SCHEMA SQLITE3 - Tsenako
--  Exécution :  php app/database/init_db.php          (crée / complète)
--               php app/database/init_db.php --fresh  (repart de zéro)
-- =====================================================================
-- Les clés étrangères ne sont appliquées par SQLite que si on l'active
-- (à refaire sur CHAQUE connexion PDO, pas seulement ici).
PRAGMA foreign_keys = ON;

-- Utilisateurs : inscription et connexion.
CREATE TABLE
    IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL, -- jamais de mot de passe en clair
        role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')), -- attribué côté serveur
        created_at TEXT NOT NULL DEFAULT (datetime ('now')),
        email_verified_at TEXT,
        pending_email TEXT, -- nouvelle adresse en attente de confirmation
        updated_at TEXT
    );

-- ÉTAPE 3 : préférences de l'utilisateur, enregistrées côté serveur (donc retrouvées depuis n'importe quel navigateur).
-- Une ligne par utilisateur ; sans ligne, les valeurs par défaut s'appliquent (voir UserRepository).
CREATE TABLE
    IF NOT EXISTS user_preferences (
        user_id INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
        language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
        notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
        updated_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

-- ÉTAPE 4 : anti-doublon. Chaque formulaire porte un identifiant de demande à usage unique ;
-- si la même demande arrive deux fois (nouvel essai après coupure), la seconde n'est pas rejouée.
CREATE TABLE
    IF NOT EXISTS processed_requests (
        request_id TEXT PRIMARY KEY, -- 32 caractères hexadécimaux tirés au hasard à l'affichage du formulaire
        user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
        path TEXT NOT NULL,
        result_url TEXT, -- NULL tant que la demande n'a pas abouti à une redirection (succès)
        claimed_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_processed_requests_date ON processed_requests (claimed_at);

CREATE TABLE
    IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE COLLATE NOCASE,
        description TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now')),
        deleted_at TEXT -- suppression logique : NULL = active, date = dans la corbeille
    );

-- Produits du magasin.
CREATE TABLE
    IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        sku TEXT NOT NULL UNIQUE COLLATE NOCASE, -- référence unique
        description TEXT,
        price INTEGER NOT NULL DEFAULT 0 CHECK (price >= 0), -- en Ariary (entier)
        stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
        min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0), -- seuil d'alerte
        -- RESTRICT : impossible de supprimer une catégorie ou un utilisateur
        -- encore référencé -> pas de données orphelines, pas de cascade surprise.
        category_id INTEGER NOT NULL REFERENCES categories (id) ON DELETE RESTRICT,
        owner_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
        -- BESOIN 7 : suppression logique. NULL = actif, date = dans la corbeille.
        deleted_at TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now')),
        updated_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

-- BESOIN 4 : index pour que liste, tri, filtre et recherche restent rapides.
CREATE INDEX IF NOT EXISTS idx_products_deleted ON products (deleted_at);

CREATE INDEX IF NOT EXISTS idx_products_category ON products (category_id);

CREATE INDEX IF NOT EXISTS idx_products_owner ON products (owner_id);

CREATE INDEX IF NOT EXISTS idx_products_name ON products (name);

CREATE INDEX IF NOT EXISTS idx_products_created ON products (created_at);

CREATE TABLE
    IF NOT EXISTS audit_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
        action TEXT NOT NULL,
        entity TEXT NOT NULL,
        entity_id INTEGER,
        details TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

-- Journal : tout changement de rôle est noté par la base elle-même, d'où qu'il vienne
-- (l'application n'a pas d'écran pour changer un rôle). L'auteur n'est alors pas connu.
CREATE TRIGGER IF NOT EXISTS trg_users_role_audit
AFTER UPDATE OF role ON users
WHEN OLD.role <> NEW.role
BEGIN
    INSERT INTO audit_log (user_id, action, entity, entity_id, details)
    VALUES (NULL, 'role_change', 'user', NEW.id, NEW.email || ' : ' || OLD.role || ' -> ' || NEW.role);
END;

-- Commandes / Achats
-- (une seule table "orders" : les deux définitions ont été fusionnées,
--  voir les explications ; "type" est celui utilisé par stock_movements)
CREATE TABLE
    IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type TEXT,
        user_id INTEGER NOT NULL,
        total INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
        status TEXT NOT NULL DEFAULT 'draft' CHECK (
            status IN ('draft', 'validated', 'delivered', 'cancelled')
        ),
        created_at TEXT NOT NULL DEFAULT (datetime ('now')),
        FOREIGN KEY (user_id) REFERENCES users (id)
    );

-- Historique des statuts d'une commande (old_status vide = création).
CREATE TABLE
    IF NOT EXISTS order_status_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
        old_status TEXT,
        new_status TEXT NOT NULL,
        user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
        changed_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_order_status_history ON order_status_history (order_id, id);

CREATE TABLE
    IF NOT EXISTS stock_movements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER NOT NULL REFERENCES products (id) ON DELETE CASCADE,
        type TEXT NOT NULL,
        quantity INTEGER NOT NULL,
        stock_after INTEGER NOT NULL,
        order_id INTEGER REFERENCES orders (id) ON DELETE SET NULL,
        user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

-- Lignes de commande
CREATE TABLE
    IF NOT EXISTS orderLine (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL,
        product_id INTEGER NOT NULL,
        quantity INTEGER NOT NULL CHECK (quantity > 0),
        unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
        -- Prix total de cette ligne au moment de l'achat
        subtotal INTEGER GENERATED ALWAYS AS (quantity * unit_price) STORED,
        FOREIGN KEY (order_id) REFERENCES orders (id),
        FOREIGN KEY (product_id) REFERENCES products (id)
    );

CREATE TABLE
    IF NOT EXISTS user_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
        type TEXT NOT NULL CHECK (type IN ('password_reset', 'email_verify')),
        token_hash TEXT NOT NULL UNIQUE,
        expires_at TEXT NOT NULL, -- tout jeton expire
        used_at TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_user_tokens_user ON user_tokens (user_id, type);

-- Limite de tentatives de connexion.
CREATE TABLE
    IF NOT EXISTS login_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL COLLATE NOCASE,
        ip_address TEXT NOT NULL,
        success INTEGER NOT NULL DEFAULT 0 CHECK (success IN (0, 1)),
        attempted_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_login_attempts ON login_attempts (email, ip_address, attempted_at);

-- Limite des demandes de réinitialisation (enregistrées que le compte existe ou non).
CREATE TABLE
    IF NOT EXISTS password_reset_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL COLLATE NOCASE,
        ip_address TEXT NOT NULL,
        requested_at TEXT NOT NULL DEFAULT (datetime ('now'))
    );

CREATE INDEX IF NOT EXISTS idx_reset_requests_email ON password_reset_requests (email, requested_at);
CREATE INDEX IF NOT EXISTS idx_reset_requests_ip ON password_reset_requests (ip_address, requested_at);

CREATE TABLE IF NOT EXISTS commandes (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    client   TEXT NOT NULL,
    montant  INTEGER NOT NULL, -- en Ariary
    statut   TEXT NOT NULL DEFAULT 'en_attente'
             CHECK (statut IN ('en_attente', 'validee', 'livree', 'annulee', 'payee')),
    date_cmd TEXT NOT NULL DEFAULT (date('now')) -- 'AAAA-MM-JJ'
);
