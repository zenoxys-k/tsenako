<?php
/**
 * Parcours complet : inscription, client (erreur puis correction), commande de deux lignes,
 * filtre et tri, refus 403, suppression d'un client, tableau de bord, mot de passe.
 *   php app/tests/scenarios_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec('PRAGMA foreign_keys = ON');
$db->exec("INSERT INTO users (id, name, email, password_hash, role) VALUES (1, 'Admin', 'admin@example.com', 'x', 'admin')");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Général')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (1, 'Souris', 'S-1', 12000, 10, 1, 1), (2, 'Clavier', 'C-1', 5000, 10, 1, 1)");
$redirect = static fn (int $s) => in_array($s, [302, 303], true);
$val = static fn (string $sql) => $db->query($sql)->fetchColumn();

// 1. Inscription puis connexion
$_SESSION = [];
check('inscription', $redirect(request('POST', '/register', ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'Motdepasse1', 'password_confirm' => 'Motdepasse1'])[0]));
check('connexion', $redirect(request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Motdepasse1'])[0]) && !empty($_SESSION['user_id']));
$alice = (int) $_SESSION['user_id'];

// 2. Client : erreur volontaire puis correction
[$status, $html] = request('POST', '/clients', ['name' => 'A', 'email' => 'pas-un-email', 'phone' => 'abc']);
check('client invalide : 422, rien enregistré', $status === 422 && (int) $val('SELECT COUNT(*) FROM customers') === 0);
check('client invalide : messages par champ, saisie conservée', str_contains($html, 'Le nom doit contenir') && str_contains($html, 'Adresse e-mail invalide') && str_contains($html, 'Téléphone invalide') && str_contains($html, 'value="pas-un-email"'));
check('client corrigé : créé', $redirect(request('POST', '/clients', ['name' => 'Rakoto', 'email' => 'rakoto@example.com', 'phone' => '034 12 345 67'])[0]) && (int) $val('SELECT COUNT(*) FROM customers') === 1);
check('e-mail client déjà pris refusé', str_contains(request('POST', '/clients', ['name' => 'Autre', 'email' => 'RAKOTO@example.com'])[1], 'existe déjà'));
$cid = (int) $val('SELECT id FROM customers');

// 3. Commande de deux lignes pour ce client
[$status, $html] = request('POST', '/commandes', ['customer_id' => '']);
check('commande sans client refusée', $status === 422 && str_contains($html, 'Choisissez un client'));
request('POST', '/commandes', ['customer_id' => $cid]);
$oid = (int) $val('SELECT MAX(id) FROM orders');
check('commande liée au client', (int) $val("SELECT customer_id FROM orders WHERE id = $oid") === $cid);
request('POST', "/commandes/$oid/lignes", ['product_id' => 1, 'quantity' => 2]);
request('POST', "/commandes/$oid/lignes", ['product_id' => 2, 'quantity' => 1]);
check('2 lignes, total 29 000', (int) $val("SELECT COUNT(*) FROM orderLine WHERE order_id = $oid") === 2 && (int) $val("SELECT total FROM orders WHERE id = $oid") === 29000);
request('POST', "/commandes/$oid/statut", ['status' => 'validated']);

// Une 2e commande plus petite, pour tester le tri
request('POST', '/commandes', ['customer_id' => $cid]);
$oid2 = (int) $val('SELECT MAX(id) FROM orders');
request('POST', "/commandes/$oid2/lignes", ['product_id' => 2, 'quantity' => 1]);

// 4. Filtrer, trier, détail
$pos = static fn (string $html, int $id) => strpos($html, "/commandes/$id\"");
[, $html] = request('GET', '/commandes?tri=total&sens=asc');
check('tri total croissant', $pos($html, $oid2) < $pos($html, $oid));
[, $html] = request('GET', '/commandes?tri=total&sens=desc');
check('tri total décroissant', $pos($html, $oid) < $pos($html, $oid2));
[, $html] = request('GET', '/commandes?tri=nimporte; DROP TABLE orders');
check('tri inconnu ignoré', str_contains($html, "/commandes/$oid\"") && (int) $val('SELECT COUNT(*) FROM orders') === 2);
[, $html] = request('GET', '/commandes?statut=validated&tri=total&sens=asc');
check('filtre + tri : une seule commande, filtre gardé dans les liens de tri', str_contains($html, "/commandes/$oid\"") && !str_contains($html, "/commandes/$oid2\"") && str_contains($html, 'statut=validated&amp;tri=client'));
check('le client apparaît dans la liste', str_contains($html, 'Rakoto'));
[$status, $html] = request('GET', "/commandes/$oid");
check('détail : client, 2 lignes, total', $status === 200 && str_contains($html, 'Rakoto') && str_contains($html, 'Souris') && str_contains($html, 'Clavier'));

// 5. Actions interdites pour un compte utilisateur
[$status, $html] = request('POST', "/commandes/$oid/annuler");
check('annulation gestionnaire : 403 avec explication', $status === 403 && str_contains($html, 'Action réservée aux administrateurs'));
check('catégories : 403', request('GET', '/categories')[0] === 403);
$db->exec("INSERT INTO customers (id, name, owner_id) VALUES (99, 'Client admin', 1)");
[$status, $html] = request('GET', '/clients/99/modifier');
check('client d\'un autre : 403 explicite', $status === 403 && str_contains($html, 'appartient à un autre utilisateur'));
check('client d\'un autre : suppression refusée', request('POST', '/clients/99/supprimer')[0] === 403 && (int) $val('SELECT COUNT(*) FROM customers WHERE id = 99') === 1);
check('client d\'un autre invisible dans la liste et le choix de commande', !str_contains(request('GET', '/clients')[1], 'Client admin') && !str_contains(request('GET', '/commandes/nouvelle')[1], 'Client admin'));
check('commande pour le client d\'un autre refusée', request('POST', '/commandes', ['customer_id' => 99])[0] === 422);

// 6. Suppression avec confirmation et données liées
check('confirmation avant suppression', str_contains(request('GET', "/clients/$cid/supprimer")[1], 'ne peut pas être supprimé') || str_contains(request('GET', "/clients/$cid/supprimer")[1], 'la suppression est impossible'));
[$status, $html] = request('POST', "/clients/$cid/supprimer");
check('client avec commandes : suppression bloquée, commandes intactes', $status === 422 && str_contains($html, 'commande(s)') && (int) $val('SELECT COUNT(*) FROM customers WHERE id = ' . $cid) === 1 && (int) $val('SELECT COUNT(*) FROM orders') === 2);
request('POST', '/clients', ['name' => 'Sans commande']);
$free = (int) $val("SELECT id FROM customers WHERE name = 'Sans commande'");
check('client sans commande : page de confirmation', str_contains(request('GET', "/clients/$free/supprimer")[1], 'Oui, supprimer'));
check('client sans commande : supprimé', $redirect(request('POST', "/clients/$free/supprimer")[0]) && (int) $val("SELECT COUNT(*) FROM customers WHERE id = $free") === 0);
check('suppression journalisée', (int) $val("SELECT COUNT(*) FROM audit_log WHERE entity = 'customer' AND action = 'purge'") === 1);
request('POST', "/commandes/$oid2/statut", ['status' => 'cancelled']);
check('annulation : le stock revient', (int) $val('SELECT stock FROM products WHERE id = 2') === 9);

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
check('ancien mot de passe correct : accepté', $redirect(request('POST', '/profil/mot-de-passe', ['current_password' => 'Motdepasse1', 'new_password' => 'Nouveau123', 'new_password_confirm' => 'Nouveau123'])[0]));
$_SESSION = [];
check('connexion avec le nouveau mot de passe', $redirect(request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Nouveau123'])[0]));
$_SESSION = [];
check('l\'ancien ne marche plus', request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Motdepasse1'])[0] === 422);

echo $failures === 0 ? "Tous les tests passent.\n" : "$failures échec(s).\n";
ob_end_flush();
exit($failures === 0 ? 0 : 1);
