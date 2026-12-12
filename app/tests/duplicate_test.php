<?php
/**
 * Étape 4 : un nouvel essai (après coupure du réseau) ne doit jamais créer de doublon.
 *   php app/tests/duplicate_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec("INSERT INTO users (id, name, email, password_hash, role, email_verified_at) VALUES (1, 'Admin', 'admin@example.com', 'x', 'admin', datetime('now'))");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Général')");
$_SESSION['user_id'] = 1;

$count = static fn (string $table): int => (int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
$id = static fn (): string => bin2hex(random_bytes(16));
$flash = static function (): string {
    $text = implode(' | ', array_column($_SESSION['flashes'] ?? [], 'message'));
    unset($_SESSION['flashes']);
    return $text;
};
$product = ['name' => 'Souris', 'sku' => 'S-1', 'price' => '12000', 'stock' => '10', 'min_stock' => '5', 'category_id' => '1'];

// --- Les formulaires portent bien un identifiant de demande, différent à chaque affichage ---
$html = request('GET', '/produits/nouveau')[1];
preg_match_all('/name="_request_id" value="([a-f0-9]{32})"/', $html, $m);
check('formulaire : champ _request_id présent', count($m[1]) >= 1);
check('formulaire : identifiant différent à chaque affichage', $m[1][0] !== (preg_match('/name="_request_id" value="([a-f0-9]{32})"/', request('GET', '/produits/nouveau')[1], $n) ? $n[1] : ''));

// --- Création de produit envoyée deux fois avec le même identifiant ---
$rid = $id();
[$status] = request('POST', '/produits', $product + ['_request_id' => $rid]);
check('1er envoi : produit créé', $status === 303 && $count('products') === 1);
$flash();
[$status] = request('POST', '/produits', $product + ['_request_id' => $rid]);
check('2e envoi identique (nouvel essai) : aucun doublon', $count('products') === 1);
check('2e envoi : redirigé avec un message clair', $status === 303 && str_contains($flash(), 'déjà été enregistrée'));
request('POST', '/produits', $product + ['_request_id' => $rid]);
check('3e envoi : toujours un seul produit', $count('products') === 1);

// --- Sans le mécanisme, un nouvel essai crée bien un doublon (preuve que le test est utile) ---
$product2 = ['sku' => 'N-1', 'name' => 'Nu'] + $product;
request('POST', '/commandes');
request('POST', '/commandes');
check('sans identifiant : deux commandes (comportement d\'avant)', $count('orders') === 2);

// --- Commande : même identifiant = une seule commande ---
$rid = $id();
request('POST', '/commandes', ['_request_id' => $rid]);
request('POST', '/commandes', ['_request_id' => $rid]);
request('POST', '/commandes', ['_request_id' => $rid]);
check('commande : trois envois, une seule commande créée (2 + 1)', $count('orders') === 3);
$orderId = (int) $db->query('SELECT MAX(id) FROM orders')->fetchColumn();
$redirect = $db->query("SELECT result_url FROM processed_requests WHERE request_id = '$rid'")->fetchColumn();
check('l\'adresse du résultat est retenue pour le nouvel essai', $redirect === "/commandes/$orderId");

// --- Ligne de commande : le stock n'est retiré qu'une fois ---
$productId = (int) $db->query("SELECT id FROM products LIMIT 1")->fetchColumn();
$rid = $id();
request('POST', "/commandes/$orderId/lignes", ['product_id' => $productId, 'quantity' => '2', '_request_id' => $rid]);
request('POST', "/commandes/$orderId/lignes", ['product_id' => $productId, 'quantity' => '2', '_request_id' => $rid]);
check('ligne ajoutée une seule fois', $count('orderLine') === 1);
check('stock : 10 - 2 = 8 (pas 6)', (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn() === 8);

// --- Première tentative refusée (saisie invalide) : un nouvel essai corrigé n'est pas bloqué à tort ---
$rid = $id();
$bad = ['name' => '', 'sku' => 'B-1'] + $product;
[$status] = request('POST', '/produits', $bad + ['_request_id' => $rid]);
check('saisie invalide : refusée (422), rien créé', $status === 422 && $count('products') === 1);
request('POST', '/produits', ['name' => 'Bien', 'sku' => 'B-1'] + $product + ['_request_id' => $rid]);
check('renvoi immédiat avec le même identifiant : mis en attente (anti-course), rien créé', $count('products') === 1 && str_contains($flash(), 'en cours de traitement'));
$db->exec("UPDATE processed_requests SET claimed_at = datetime('now', '-10 seconds') WHERE request_id = '$rid'");
request('POST', '/produits', ['name' => 'Bien', 'sku' => 'B-1'] + $product + ['_request_id' => $rid]);
check('quelques secondes plus tard : la saisie corrigée est enregistrée', $count('products') === 2);
request('POST', '/produits', ['name' => 'Bien', 'sku' => 'B-1'] + $product + ['_request_id' => $rid]);
check('puis un nouvel essai ne crée plus rien', $count('products') === 2);

// --- Protections ---
$before = $count('products');
request('POST', '/produits', ['name' => 'Pirate', 'sku' => 'P-1'] + $product + ['_request_id' => 'pas-un-identifiant']);
check('identifiant mal formé : ignoré, traité comme une demande normale', $count('products') === $before + 1);
request('POST', '/produits', ['name' => 'Autre', 'sku' => 'A-1'] + $product + ['_request_id' => $id()], false);
check('sans jeton CSRF : rien créé, même avec un identifiant', $count('products') === $before + 1);
$rid = $id();
request('POST', '/produits', ['name' => 'Redir', 'sku' => 'R-1'] + $product + ['_request_id' => $rid]);
$db->exec("UPDATE processed_requests SET result_url = 'https://autre-site.example/piege' WHERE request_id = '$rid'");
[$status] = request('POST', '/produits', ['name' => 'Redir', 'sku' => 'R-1'] + $product + ['_request_id' => $rid]);
check('redirection de nouvel essai : jamais vers un autre site', $status === 303 && $lastLocation === '/');
check('anciennes demandes purgées après 2 jours',
    ($db->exec("UPDATE processed_requests SET claimed_at = datetime('now', '-3 days') WHERE request_id = '$rid'") || true)
    && (request('POST', '/commandes', ['_request_id' => $id()]) || true)
    && $db->query("SELECT COUNT(*) FROM processed_requests WHERE request_id = '$rid'")->fetchColumn() == 0);

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures ÉCHEC(S).\n";
exit($failures === 0 ? 0 : 1);
