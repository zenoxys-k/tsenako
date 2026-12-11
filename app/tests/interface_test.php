<?php
/**
 * Tests d'interface : fil d'Ariane, messages, contexte conservé, listes vides.
 *   php app/tests/interface_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec("INSERT INTO users (id, name, email, password_hash, role) VALUES (1, 'Admin', 'admin@example.com', 'x', 'admin')");
$_SESSION['user_id'] = 1;

$crumbs = static fn (string $html) => str_contains($html, 'class="breadcrumb"');
$has = static fn (string $url, string $text) => str_contains(request('GET', $url)[1], $text);

check('vide : catégories', $has('/categories', 'Aucune catégorie. Créez-en une'));
check('vide : produit sans catégorie', $has('/produits/nouveau', 'Créez d’abord une catégorie'));
check('vide : corbeille', $has('/corbeille', 'La corbeille est vide. Les produits'));
check('vide : commandes', $has('/commandes', 'pour créer la première'));
check('vide : clients', $has('/clients', 'Aucun client pour le moment'));
check('nouvelle commande sans client : consigne claire', $has('/commandes/nouvelle', 'Créez d’abord un client'));
check('vide : tableau de bord', $has('/tableau-de-bord', 'Choisissez une période plus longue'));

$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Général')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (1, 'Souris', 'S-1', 100, 5, 1, 1)");

$db->exec("INSERT INTO customers (id, name, owner_id) VALUES (1, 'Client Test', 1)");
request('GET', '/commandes?statut=draft');
request('POST', '/commandes', ['customer_id' => 1]);
$id = (int) $db->query('SELECT MAX(id) FROM orders')->fetchColumn();
[, $html] = request('GET', "/commandes/$id");
check('message après création d\'un brouillon', str_contains($html, 'Brouillon créé'));
check('vide : commande sans ligne', str_contains($html, 'ne contient aucune ligne'));
check('commande : fil d\'Ariane qui garde le filtre', $crumbs($html) && str_contains($html, '/commandes?statut=draft'));
check('nouvelle commande : fil d\'Ariane', $crumbs(request('GET', '/commandes/nouvelle')[1]));

request('POST', "/commandes/$id/statut", ['status' => 'validated']);
check('erreur : validation sans ligne', $has("/commandes/$id", 'flash-error'));
request('POST', "/commandes/$id/lignes", ['product_id' => 1, 'quantity' => 99]);
[, $html] = request('GET', "/commandes/$id");
check('erreur : stock insuffisant, saisie conservée', str_contains($html, 'stock insuffisant') && str_contains($html, 'value="99"'));
request('POST', "/commandes/$id/lignes", ['product_id' => 1, 'quantity' => 1]);
check('succès : ligne ajoutée', $has("/commandes/$id", 'Ligne ajoutée'));
request('POST', "/commandes/$id/statut", ['status' => 'validated']);
check('succès : commande validée', $has("/commandes/$id", 'Commande validée.'));

$db->exec("UPDATE products SET deleted_at = datetime('now') WHERE id = 1");
[$status] = request('POST', '/corbeille/1/purger');
check('purge d\'un produit commandé : message, pas de page 403', $status === 303 && $has('/corbeille', 'il reste dans la corbeille'));

foreach (['/produits/nouveau', '/categories/nouveau', '/categories/1/modifier', '/categories/1/supprimer', '/profil', '/corbeille'] as $url) {
    check("fil d'Ariane : $url", $crumbs(request('GET', $url)[1]));
}
check('fil d\'Ariane après un refus de suppression', $crumbs(request('POST', '/categories/1/supprimer')[1]));
check('?q[]=x ne provoque pas d\'erreur', request('GET', '/produits?q[]=x')[0] === 200);
check('formulaire expiré : consigne claire', str_contains(request('POST', '/commandes', [], false)[1], 'Votre formulaire a expiré'));

$_SESSION = [];
check('fil d\'Ariane après une erreur de connexion', $crumbs(request('POST', '/login', ['email' => '', 'password' => ''])[1]));

echo $failures === 0 ? "Tous les tests passent.\n" : "$failures échec(s).\n";
ob_end_flush();
exit($failures === 0 ? 0 : 1);
