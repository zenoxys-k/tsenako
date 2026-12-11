<?php
/**
 * Tests des alertes du tableau de bord : stock bas, commandes en retard, liens vers les listes filtrées.
 *   php app/tests/alerts_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec("INSERT INTO users (id, name, email, password_hash, role) VALUES (1, 'Admin', 'admin@example.com', 'x', 'admin'), (2, 'Alice', 'alice@example.com', 'x', 'user')");
$db->exec("UPDATE users SET email_verified_at = datetime('now')");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Général')");
// Seuil propre à chaque produit : A (2 <= 5) et B (0 <= 5) alertent, C (4 > 3) non, D (supprimé) non.
$db->exec("INSERT INTO products (id, name, sku, price, stock, min_stock, category_id, owner_id, deleted_at) VALUES
    (1, 'A', 'A-1', 100, 2, 5, 1, 2, NULL),
    (2, 'B', 'B-1', 100, 0, 5, 1, 1, NULL),
    (3, 'C', 'C-1', 100, 4, 3, 1, 2, NULL),
    (4, 'D', 'D-1', 100, 0, 5, 1, 2, datetime('now'))");
// Commandes : 10 = validée ancienne (retard), 11 = validée récente, 12 = brouillon ancien, 13 = livrée ancienne, 14 = validée ancienne d'un autre client.
$db->exec("INSERT INTO orders (id, user_id, total, status, created_at) VALUES
    (10, 2, 100, 'validated', datetime('now', '-5 days')),
    (11, 2, 100, 'validated', datetime('now', '-1 days')),
    (12, 2, 100, 'draft',     datetime('now', '-9 days')),
    (13, 2, 100, 'delivered', datetime('now', '-9 days')),
    (14, 1, 100, 'validated', datetime('now', '-8 days'))");

$count = static fn (string $html, string $label): ?string => preg_match('/' . $label . '<\/strong>\s*<a[^>]*>(\d+) /u', $html, $m) ? $m[1] : null;

// Administrateur : voit tout.
$_SESSION['user_id'] = 1;
[$status, $dash] = request('GET', '/tableau-de-bord');
check('tableau de bord accessible', $status === 200);
check('alerte stock bas : 2 produits (seuil par produit, supprimé exclu)', $count($dash, 'Stock bas :') === '2');
check('alerte retard : 2 commandes (validées, anciennes)', $count($dash, 'Commandes en retard :') === '2');
check('alerte avec icône ET texte', str_contains($dash, '<span aria-hidden="true">⚠</span> <strong>Stock bas :</strong>') && str_contains($dash, '<strong>Commandes en retard :</strong>'));

[, $list] = request('GET', '/produits?stock=alert');
preg_match('/<p class="lede">(\d+) produit/u', $list, $m);
check('lien stock bas = liste filtrée de même taille', ($m[1] ?? '?') === '2');
[, $list] = request('GET', '/commandes?statut=validated&retard=1');
preg_match('/<strong>(\d+)<\/strong> commande\(s\)/u', $list, $m);
check('lien retard = liste filtrée de même taille', ($m[1] ?? '?') === '2');
check('liste retard : message du filtre actif', str_contains($list, 'commandes en retard'));
check('liste retard : la validée récente n\'y est pas', !str_contains($list, '/commandes/11"'));

// Utilisateur : ses propres produits et commandes seulement.
$_SESSION['user_id'] = 2;
[, $dash] = request('GET', '/tableau-de-bord');
check('utilisateur : stock bas = ses produits (1)', $count($dash, 'Stock bas :') === '1');
check('utilisateur : retard = ses commandes (1)', $count($dash, 'Commandes en retard :') === '1');
[, $list] = request('GET', '/produits?stock=alert&mine=1');
preg_match('/<p class="lede">(\d+) produit/u', $list, $m);
check('utilisateur : lien stock bas = liste', ($m[1] ?? '?') === '1');
[, $list] = request('GET', '/commandes?statut=validated&retard=1');
preg_match('/<strong>(\d+)<\/strong> commande\(s\)/u', $list, $m);
check('utilisateur : lien retard = liste', ($m[1] ?? '?') === '1');

// Rien à signaler : message explicite (icône + texte), sans lien.
$db->exec("UPDATE products SET stock = 50");
$db->exec("UPDATE orders SET status = 'delivered'");
[, $dash] = request('GET', '/tableau-de-bord');
check('aucune alerte : message rassurant avec icône', str_contains($dash, '✔</span> <strong>Stock bas :</strong> aucun') && str_contains($dash, '✔</span> <strong>Commandes en retard :</strong> aucune'));

echo $failures === 0 ? "Tous les tests passent.\n" : "$failures échec(s).\n";
ob_end_flush();
exit($failures === 0 ? 0 : 1);
