<?php
/**
 * Parcours complet, du point de vue du client (utilisateur) puis du gestionnaire (admin) :
 * inscription, produit (erreur puis correction), commande de deux lignes, filtre et tri,
 * refus 403, suppression et données liées, tableau de bord, mot de passe.
 *   php app/tests/scenarios_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec('PRAGMA foreign_keys = ON');
$db->exec("INSERT INTO users (id, name, email, password_hash, role) VALUES (1, 'Gestionnaire', 'admin@example.com', 'x', 'admin')");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Général')");
$redirect = static fn (int $s) => in_array($s, [302, 303], true);
$val = static fn (string $sql) => $db->query($sql)->fetchColumn();

// 1. Inscription puis connexion (le rôle est toujours « user » à l'inscription)
$_SESSION = [];
check('inscription', $redirect(request('POST', '/register', ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'Motdepasse1', 'password_confirm' => 'Motdepasse1', 'role' => 'admin'])[0]));
check('rôle imposé : user', $val("SELECT role FROM users WHERE email = 'alice@example.com'") === 'user');
// Comptes à l'adresse confirmée : sans cela, toute écriture est refusée.
$db->exec("UPDATE users SET email_verified_at = datetime('now')");
check('connexion', $redirect(request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Motdepasse1'])[0]) && !empty($_SESSION['user_id']));
$alice = (int) $_SESSION['user_id'];

// 2. Produit : erreur volontaire puis correction
[$status, $html] = request('POST', '/produits', ['name' => 'S', 'sku' => '', 'price' => '-5', 'stock' => 'abc', 'min_stock' => '5', 'category_id' => '1']);
check('produit invalide : 422, rien enregistré', $status === 422 && (int) $val('SELECT COUNT(*) FROM products') === 0);
check('produit invalide : saisie conservée', str_contains($html, 'value="S"'));
request('POST', '/produits', ['name' => 'Souris', 'sku' => 'S-1', 'price' => '12000', 'stock' => '10', 'min_stock' => '5', 'category_id' => '1']);
request('POST', '/produits', ['name' => 'Clavier', 'sku' => 'C-1', 'price' => '5000', 'stock' => '10', 'min_stock' => '5', 'category_id' => '1']);
check('produits corrigés : créés', (int) $val('SELECT COUNT(*) FROM products') === 2);
[$p1, $p2] = array_map('intval', $db->query('SELECT id FROM products ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

// 3. Commande de deux lignes
request('POST', '/commandes');
$oid = (int) $val('SELECT MAX(id) FROM orders');
request('POST', "/commandes/$oid/lignes", ['product_id' => $p1, 'quantity' => 2]);
request('POST', "/commandes/$oid/lignes", ['product_id' => $p2, 'quantity' => 1]);
check('2 lignes, total 29 000', (int) $val("SELECT COUNT(*) FROM orderLine WHERE order_id = $oid") === 2 && (int) $val("SELECT total FROM orders WHERE id = $oid") === 29000);
request('POST', "/commandes/$oid/statut", ['status' => 'validated']);
request('POST', '/commandes');
$oid2 = (int) $val('SELECT MAX(id) FROM orders');
request('POST', "/commandes/$oid2/lignes", ['product_id' => $p2, 'quantity' => 1]);

// 4. Filtrer, trier, détail
$pos = static fn (string $html, int $id) => strpos($html, "/commandes/$id\"");
[, $html] = request('GET', '/commandes?tri=total&sens=asc');
check('tri total croissant', $pos($html, $oid2) < $pos($html, $oid));
[, $html] = request('GET', '/commandes?tri=total&sens=desc');
check('tri total décroissant', $pos($html, $oid) < $pos($html, $oid2));
check('tri inconnu ignoré', request('GET', '/commandes?tri=x; DROP TABLE orders')[0] === 200 && (int) $val('SELECT COUNT(*) FROM orders') === 2);
[, $html] = request('GET', '/commandes?statut=validated&tri=total&sens=asc');
check('filtre statut + tri, filtre gardé dans les liens de tri', str_contains($html, "/commandes/$oid\"") && !str_contains($html, "/commandes/$oid2\"") && str_contains($html, 'statut=validated&amp;tri=date'));
check('formulaire de filtre présent', str_contains($html, 'name="statut"') && str_contains($html, 'name="du"'));
[$status, $html] = request('GET', "/commandes/$oid");
check('détail : lignes et total', $status === 200 && str_contains($html, 'Souris') && str_contains($html, 'Clavier') && str_contains($html, '29'));

// 5. Actions interdites pour un client (compte user)
[$status, $html] = request('POST', "/commandes/$oid/annuler");
check('annulation gestionnaire : 403 avec explication', $status === 403 && str_contains($html, 'Action réservée aux gestionnaires'));
check('catégories : 403', request('GET', '/categories')[0] === 403);
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (99, 'Produit admin', 'ADM-1', 100, 1, 1, 1)");
[$status, $html] = request('GET', '/produits/99/modifier');
check('produit d\'un autre : 403 explicite', $status === 403 && str_contains($html, 'appartient à un autre utilisateur'));
check('commande d\'un autre client invisible (404)', ($db->exec("INSERT INTO orders (id, user_id) VALUES (500, 1)") || true) && request('GET', '/commandes/500')[0] === 404);

// 6. Suppression avec confirmation et données liées
check('confirmation avant suppression', str_contains(request('GET', "/produits/$p1/supprimer")[1], 'vraiment supprimer'));
request('POST', "/produits/$p1/supprimer");
check('produit commandé : corbeille (ligne gardée)', !empty($val("SELECT deleted_at FROM products WHERE id = $p1")) && (int) $val("SELECT COUNT(*) FROM orderLine WHERE product_id = $p1") === 1);
check('la commande garde ses lignes et le nom du produit', str_contains(request('GET', "/commandes/$oid")[1], 'Souris'));
request('POST', "/corbeille/$p1/purger");
check('purge refusée pour un client', (int) $val("SELECT COUNT(*) FROM products WHERE id = $p1") === 1);
check('catégorie utilisée : suppression refusée', request('POST', '/categories/1/supprimer')[0] === 403);
request('POST', "/commandes/$oid2/statut", ['status' => 'cancelled']);
check('annulation : le stock revient', (int) $val("SELECT stock FROM products WHERE id = $p2") === 9);

// 7. Tableau de bord = listes
$today = date('Y-m-d');
[, $dash] = request('GET', '/tableau-de-bord');
[, $list] = request('GET', "/commandes?du=$today&au=$today&statut=ca");
preg_match('/Chiffre d’affaires sur 7 jours[^<]*<a[^>]*><strong>([^<]+)</u', $dash, $m1);
preg_match('/total <strong>([^<]+)</u', $list, $m2);
check('CA du tableau de bord = total de la liste liée (' . ($m1[1] ?? '?') . ' / ' . ($m2[1] ?? '?') . ')', isset($m1[1], $m2[1]) && $m1[1] === $m2[1] && str_contains($m1[1], '29'));
preg_match('/Commandes du jour[^<]*<a[^>]*><strong>(\d+)/u', $dash, $n1);
[, $list] = request('GET', "/commandes?du=$today&au=$today");
preg_match('/<strong>(\d+)<\/strong> commande\(s\)/u', $list, $n2);
check('commandes du jour = liste liée', ($n1[1] ?? 'a') === ($n2[1] ?? 'b') && $n1[1] === '2');

// 8. Mot de passe : l'ancien est exigé
[$status, $html] = request('POST', '/profil/mot-de-passe', ['current_password' => 'FAUX', 'new_password' => 'Nouveau123', 'new_password_confirm' => 'Nouveau123']);
check('mauvais ancien mot de passe refusé', $status === 422 && str_contains($html, 'Mot de passe actuel incorrect'));
check('ancien correct : accepté', $redirect(request('POST', '/profil/mot-de-passe', ['current_password' => 'Motdepasse1', 'new_password' => 'Nouveau123', 'new_password_confirm' => 'Nouveau123'])[0]));
$_SESSION = [];
check('connexion avec le nouveau', $redirect(request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Nouveau123'])[0]));
$_SESSION = [];
check('l\'ancien ne marche plus', request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Motdepasse1'])[0] === 422);

// Vue du gestionnaire : toutes les commandes, avec le nom du client, et il peut annuler
$_SESSION = ['user_id' => 1];
[, $html] = request('GET', '/commandes?tri=client&sens=asc');
check('gestionnaire : colonne Client = nom de l\'utilisateur', str_contains($html, 'Alice') && str_contains($html, 'Annuler (gestionnaire)'));
check('gestionnaire : annulation autorisée', $redirect(request('POST', "/commandes/$oid/annuler")[0]) && $val("SELECT status FROM orders WHERE id = $oid") === 'cancelled');

echo $failures === 0 ? "Tous les tests passent.\n" : "$failures échec(s).\n";
ob_end_flush();
exit($failures === 0 ? 0 : 1);
