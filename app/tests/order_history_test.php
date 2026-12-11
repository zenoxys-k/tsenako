<?php
/**
 * Tests de l'historique et des transitions de statut, par les vraies routes, sur une base en mémoire.
 *   php app/tests/order_history_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec("INSERT INTO users (id, name, email, password_hash, role, email_verified_at) VALUES
    (1, 'Gestionnaire', 'admin@example.com', 'x', 'admin', datetime('now')),
    (2, 'Client', 'client@example.com', 'x', 'user', datetime('now')),
    (3, 'Autre', 'autre@example.com', 'x', 'user', datetime('now'))");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Essai')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, category_id, owner_id) VALUES (1, 'Objet', 'OBJ-1', 100, 100, 1, 1)");

/** Crée une commande du client et la place dans le statut voulu. */
function order(string $status): int
{
    global $db;
    $_SESSION['user_id'] = 2;
    request('POST', '/commandes');
    $id = (int) $db->query('SELECT MAX(id) FROM orders')->fetchColumn();
    request('POST', "/commandes/$id/lignes", ['product_id' => '1', 'quantity' => '1']);
    $db->exec("UPDATE orders SET status = '$status' WHERE id = $id");
    return $id;
}

function status(int $id): string
{
    global $db;
    return (string) $db->query("SELECT status FROM orders WHERE id = $id")->fetchColumn();
}

function history(int $id): array
{
    global $db;
    return $db->query("SELECT old_status, new_status, user_id FROM order_status_history WHERE order_id = $id ORDER BY id")->fetchAll(PDO::FETCH_NUM);
}

// Toutes les combinaisons, pour le propriétaire puis pour un autre utilisateur.
$allowed = ['draft' => ['validated', 'cancelled'], 'validated' => ['delivered', 'cancelled'], 'delivered' => [], 'cancelled' => []];
foreach (array_keys($allowed) as $from) {
    foreach (array_keys($allowed) as $to) {
        $id = order($from);
        $before = count(history($id));
        $_SESSION['user_id'] = 3;
        request('POST', "/commandes/$id/statut", ['status' => $to]);
        $otherBlocked = status($id) === $from && count(history($id)) === $before;
        $_SESSION['user_id'] = 2;
        request('POST', "/commandes/$id/statut", ['status' => $to]);
        $ok = in_array($to, $allowed[$from], true);
        check("$from -> $to : " . ($ok ? 'autorisé et noté' : 'refusé'), $otherBlocked
            && status($id) === ($ok ? $to : $from)
            && count(history($id)) === $before + ($ok ? 1 : 0));
    }
    $id = order($from);
    $_SESSION['user_id'] = 1;
    request('POST', "/commandes/$id/annuler");
    $ok = in_array($from, ['draft', 'validated'], true);
    check("gestionnaire, annulation depuis $from", status($id) === ($ok ? 'cancelled' : $from)
        && (!$ok || history($id)[1] === [$from, 'cancelled', 1]));
}

$id = order('draft');
request('POST', "/commandes/$id/statut", ['status' => 'validated']);
request('POST', "/commandes/$id/annuler"); // un utilisateur simple n'a pas ce droit
check('annulation du gestionnaire refusée au client', status($id) === 'validated');
request('POST', "/commandes/$id/statut", ['status' => 'delivered']);
check('suite complète avec auteur', history($id) === [[null, 'draft', 2], ['draft', 'validated', 2], ['validated', 'delivered', 2]]);

[$code, $html] = request('GET', "/commandes/$id");
$part = (string) strstr($html, 'Historique des statuts');
check('affichage chronologique', $code === 200 && preg_match('/Brouillon.*Validée.*Livrée/s', $part) === 1);
$_SESSION['user_id'] = 3;
check('invisible pour un autre utilisateur', request('GET', "/commandes/$id")[0] === 404);

// Si l'historique ne peut pas être écrit, le statut ne change pas.
$id = order('draft');
$db->exec("CREATE TRIGGER panne BEFORE INSERT ON order_status_history BEGIN SELECT RAISE(ABORT, 'panne'); END");
try {
    (new \app\repository\OrderRepository($db))->updateStatus($id, 2, 'draft', 'validated');
} catch (PDOException $e) {
}
check('statut et historique indissociables', status($id) === 'draft');

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures échec(s).\n";
exit($failures === 0 ? 0 : 1);
