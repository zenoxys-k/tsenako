<?php
/**
 * Tests de la suppression logique et définitive.
 *   php app/tests/suppression_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec('PRAGMA foreign_keys = ON');
$db->exec("INSERT INTO users (id, name, email, password_hash, role) VALUES (1, 'Admin', 'admin@example.com', 'x', 'admin'), (2, 'Utilisateur', 'user@example.com', 'x', 'user')");
// Comptes à l'adresse confirmée : sans cela, toute écriture est refusée.
$db->exec("UPDATE users SET email_verified_at = datetime('now')");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Pleine'), (2, 'Libre')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (1, 'Zèbre', 'Z-1', 100, 5, 1, 2), (2, 'Commandé', 'C-1', 100, 5, 1, 2)");
$db->exec("INSERT INTO orders (id, user_id) VALUES (1, 2)");
$db->exec('INSERT INTO orderLine (order_id, product_id, quantity, unit_price) VALUES (1, 2, 1, 100)');

$row = static fn (string $table, int $id) => $db->query("SELECT * FROM $table WHERE id = $id")->fetch();
$page = static fn (string $url) => request('GET', $url)[1];

// --- Produits ---
$_SESSION['user_id'] = 2;
request('POST', '/produits/1/supprimer');
check('produit : la ligne reste, deleted_at rempli', !empty($row('products', 1)['deleted_at']));
check('produit : absent de la liste et de la recherche', !str_contains($page('/produits'), '/produits/1"') && !str_contains($page('/produits?q=Z-1'), '/produits/1"'));
check('produit : page de détail introuvable', request('GET', '/produits/1')[0] === 404);
check('utilisateur : purge refusée', request('POST', '/corbeille/1/purger')[0] === 403 && $row('products', 1) !== false);

// --- Catégories ---
check('utilisateur : suppression de catégorie refusée', request('POST', '/categories/2/supprimer')[0] === 403);
$_SESSION['user_id'] = 1;
request('POST', '/categories/1/supprimer');
check('catégorie utilisée : suppression bloquée', $row('categories', 1)['deleted_at'] === null);
request('POST', '/categories/2/supprimer');
check('catégorie : la ligne reste, deleted_at rempli', !empty($row('categories', 2)['deleted_at']));
check('catégorie : absente de la liste et des menus', !str_contains($page('/categories'), 'Libre') && !str_contains($page('/produits/nouveau'), 'Libre') && !str_contains($page('/produits'), 'Libre'));
check('catégorie : modification impossible', request('GET', '/categories/2/modifier')[0] === 404);
[$status] = request('POST', '/produits', ['name' => 'Test', 'sku' => 'T-1', 'price' => '1', 'stock' => '1', 'min_stock' => '0', 'category_id' => '2']);
check('catégorie supprimée refusée pour un nouveau produit', $status === 422);
check('nom réservé par la corbeille', str_contains(request('POST', '/categories', ['name' => 'Libre'])[1], 'de la corbeille porte ce nom'));

$_SESSION['user_id'] = 2;
check('utilisateur : catégories invisibles dans la corbeille', !str_contains($page('/corbeille'), 'Libre'));
check('utilisateur : restauration et purge de catégorie refusées',
    request('POST', '/corbeille/categories/2/restaurer')[0] === 403 && request('POST', '/corbeille/categories/2/purger')[0] === 403 && !empty($row('categories', 2)['deleted_at']));

$_SESSION['user_id'] = 1;
request('POST', '/corbeille/categories/2/restaurer');
check('admin : catégorie restaurée', $row('categories', 2)['deleted_at'] === null);
check('admin : pas de purge hors corbeille', request('POST', '/corbeille/categories/2/purger')[0] === 404 && $row('categories', 2) !== false);
request('POST', '/categories/2/supprimer');
request('POST', '/corbeille/categories/2/purger');
check('admin : catégorie supprimée définitivement', $row('categories', 2) === false);

// --- Suppression définitive d'un produit ---
request('POST', '/corbeille/1/purger');
check('admin : produit supprimé définitivement', $row('products', 1) === false);
request('POST', '/produits/2/supprimer');
request('POST', '/corbeille/2/purger');
check('produit commandé : purge bloquée', $row('products', 2) !== false);

// --- Journal et données liées lors d'une restauration ---
$db->exec("INSERT INTO categories (id, name) VALUES (3, 'Restauration')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (3, 'Retour', 'R-1', 100, 7, 3, 2)");
$db->exec("INSERT INTO orderLine (order_id, product_id, quantity, unit_price) VALUES (1, 3, 1, 100)");
$logged = static fn (string $action, string $entity, int $id): bool => (bool) $db->query(
    "SELECT 1 FROM audit_log WHERE action = '$action' AND entity = '$entity' AND entity_id = $id AND user_id = 1")->fetchColumn();

request('POST', '/produits/3/supprimer');
request('POST', '/categories/3/supprimer');
check('catégorie bloquée même si son seul produit est dans la corbeille', $row('categories', 3)['deleted_at'] === null);
$_SESSION['user_id'] = 1;
request('POST', '/corbeille/3/restaurer');
$p = $row('products', 3);
check('produit restauré avec sa catégorie, son stock et sa référence', $p['deleted_at'] === null && (int) $p['category_id'] === 3 && (int) $p['stock'] === 7 && $p['sku'] === 'R-1');
check('lignes de commande conservées', (int) $db->query('SELECT COUNT(*) FROM orderLine WHERE product_id = 3')->fetchColumn() === 1);
check('journal : restauration de produit', $logged('restore', 'product', 3));
check('journal : restauration de catégorie', $logged('restore', 'category', 2));
check('journal : suppression définitive de produit', $logged('purge', 'product', 1));
check('journal : suppression définitive de catégorie', $logged('purge', 'category', 2));

echo $failures === 0 ? "Tous les tests passent.\n" : "$failures échec(s).\n";
ob_end_flush();
exit($failures === 0 ? 0 : 1);
