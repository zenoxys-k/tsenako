<?php
/**
 * Tests du journal, par les vraies routes, sur une base en mémoire.
 *   php app/tests/journal_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->prepare("INSERT INTO users (id, name, email, password_hash, role, email_verified_at) VALUES (?, ?, ?, ?, ?, datetime('now'))")
    ->execute([1, 'Admin', 'admin@example.com', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin']);
$db->prepare("INSERT INTO users (id, name, email, password_hash, email_verified_at) VALUES (?, ?, ?, ?, datetime('now'))")
    ->execute([2, 'Bob', 'bob@example.com', password_hash('User1234!', PASSWORD_DEFAULT)]);
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Essai')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (1, 'Objet', 'OBJ-1', 100, 1, 1, 1)");

function rows(string $action): array
{
    global $db;
    return $db->query("SELECT * FROM audit_log WHERE action = '$action' ORDER BY id")->fetchAll();
}

request('POST', '/login', ['email' => 'bob@example.com', 'password' => 'SecretFaux1']);
request('POST', '/login', ['email' => 'inconnu@example.com', 'password' => 'SecretFaux2']);
request('POST', '/login', ['email' => 'SecretFaux3', 'password' => 'x']);
$failed = rows('login_failed');
check('connexions échouées enregistrées', count($failed) === 3);
check('compte visé retrouvé', (int) $failed[0]['entity_id'] === 2);
$dump = static fn () => json_encode($db->query('SELECT * FROM audit_log')->fetchAll());
check('aucun mot de passe dans le journal', stripos($dump(), 'SecretFaux') === false);

$db->exec("UPDATE users SET role = 'admin' WHERE id = 2");
$db->exec("UPDATE users SET role = 'admin' WHERE id = 2"); // même rôle : rien
$db->exec("UPDATE users SET role = 'user' WHERE id = 2");
check('changements de rôle enregistrés', count(rows('role_change')) === 2);

$_SESSION['user_id'] = 1;
request('POST', '/produits/1/supprimer');
request('POST', '/corbeille/1/restaurer');
request('POST', '/produits/1/supprimer');
request('POST', '/corbeille/1/purger');
request('POST', '/categories/1/supprimer');
request('POST', '/corbeille/categories/1/purger');
check('suppressions logiques enregistrées', count(rows('delete')) === 3);
check('suppressions définitives enregistrées', count(rows('purge')) === 2);

[$status, $html] = request('GET', '/admin/journal');
check('écran visible par l\'administrateur', $status === 200 && str_contains($html, 'Connexion échouée'));
$_SESSION['user_id'] = 2;
check('refusé à un utilisateur (403)', request('GET', '/admin/journal')[0] === 403);
$_SESSION['user_id'] = 1;

$count = static fn (string $q): int => preg_match('/\((\d+) entrées\)/', request('GET', "/admin/journal?$q")[1], $m) ? (int) $m[1] : 0;
check('filtre par action', $count('action=purge') === 2);
check('filtre par utilisateur (compte visé)', $count('user=2') === 3);
$today = gmdate('Y-m-d');
$all = $count('');
check('filtre par date', $count("du=$today&au=$today") === $all && $count('au=2000-01-01') === 0);
check('filtres combinés', $count("action=login_failed&user=2&du=$today") === 1);
check('valeurs invalides ignorées', $count('action=x&user=abc&du=2026-99-99&page[]=1') === $all);

for ($i = 0; $i < 25; $i++) {
    $db->exec("INSERT INTO audit_log (action, entity) VALUES ('update', 'product')");
}
$html = request('GET', '/admin/journal?action=update&page=2')[1];
check('pagination qui garde le filtre', str_contains($html, 'Page 2 / 2') && str_contains($html, 'action=update&amp;page=1'));
check('jetons absents', !preg_match('/[a-f0-9]{64}/', $dump()));

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures échec(s).\n";
exit($failures === 0 ? 0 : 1);
