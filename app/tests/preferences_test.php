<?php
/**
 * Étape 3 : préférences de l'utilisateur (langue, notifications), enregistrées côté serveur.
 *   php app/tests/preferences_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$db->exec("INSERT INTO users (id, name, email, password_hash, role, email_verified_at) VALUES
    (1, 'Admin', 'admin@example.com', 'x', 'admin', datetime('now'))");
$db->prepare("INSERT INTO users (id, name, email, password_hash, email_verified_at) VALUES (2, 'Alice', 'alice@example.com', ?, datetime('now'))")
    ->execute([password_hash('Alice1234', PASSWORD_DEFAULT)]);
$db->exec("INSERT INTO users (id, name, email, password_hash, email_verified_at) VALUES (3, 'Bob', 'bob@example.com', 'x', datetime('now'))");
$db->exec("INSERT INTO categories (id, name) VALUES (1, 'Général')");
$db->exec("INSERT INTO products (id, name, sku, price, stock, min_stock, category_id, owner_id) VALUES (1, 'Souris', 'S-1', 100, 0, 5, 1, 2)"); // en rupture

$pref = static fn (int $id): ?array => $db->query("SELECT language, notifications_enabled FROM user_preferences WHERE user_id = $id")->fetch() ?: null;
$page = static fn (string $url): string => request('GET', $url)[1];

// --- La table existe, avec une ligne par utilisateur au plus ---
check('table user_preferences présente dans le schéma', (bool) $db->query("SELECT 1 FROM sqlite_master WHERE name = 'user_preferences'")->fetch());
$_SESSION['user_id'] = 2;
$html = $page('/profil');
check('sans préférence enregistrée : français et notifications actives par défaut', str_contains($html, 'Mon profil') && str_contains($html, 'value="fr" selected') && str_contains($html, 'name="notifications" type="checkbox" value="1" checked'));
check('notification de stock visible par défaut (1 produit en rupture)', str_contains($page('/produits'), 'class="stock-alert"'));

// --- Changer la langue : tout l'écran change ---
[$status] = request('POST', '/profil/preferences', ['language' => 'en', 'notifications' => '1']);
check('enregistrement : redirection', $status === 303);
check('langue enregistrée dans user_preferences', $pref(2) === ['language' => 'en', 'notifications_enabled' => 1]);
$html = $page('/profil');
check('anglais : menu traduit', str_contains($html, 'Dashboard') && str_contains($html, 'Log out') && str_contains($html, '<html lang="en">'));
check('anglais : page profil et message traduits', str_contains($html, 'My profile') && str_contains($html, 'Preferences saved.'));
check('anglais : titre des produits traduit', str_contains($page('/produits'), '<title>Products · Tsenako</title>'));
check('anglais : page 404 traduite', str_contains(request('GET', '/nimporte-quoi')[1], 'Page not found'));
check('les autres utilisateurs ne sont pas touchés', $pref(3) === null && $pref(1) === null);

// --- Notifications ---
request('POST', '/profil/preferences', ['language' => 'en']); // case décochée : le champ n'est pas envoyé
check('notifications désactivées enregistrées', $pref(2) === ['language' => 'en', 'notifications_enabled' => 0]);
check('notifications désactivées : plus de badge de stock', !str_contains($page('/produits'), 'class="stock-alert"'));
request('POST', '/profil/preferences', ['language' => 'fr', 'notifications' => '1']);
check('retour au français, notifications actives, toujours une seule ligne', $pref(2) === ['language' => 'fr', 'notifications_enabled' => 1]
    && (int) $db->query('SELECT COUNT(*) FROM user_preferences WHERE user_id = 2')->fetchColumn() === 1);
check('notifications réactivées : badge de retour, en français', str_contains($page('/produits'), 'produit(s) en alerte de stock'));

// --- Refus côté serveur (le formulaire n'est pas la seule porte d'entrée) ---
$before = $pref(2);
[$status] = request('POST', '/profil/preferences', ['language' => 'de', 'notifications' => '1']);
check('langue inconnue : refusée (422), rien n\'est enregistré', $status === 422 && $pref(2) === $before);
[$status] = request('POST', '/profil/preferences', ['language' => ['en']]);
check('langue en tableau : refusée', $status === 422 && $pref(2) === $before);
[$status] = request('POST', '/profil/preferences', ['language' => 'en', 'role' => 'admin']);
check('champ role : refusé, rien n\'est enregistré', $status === 422 && $pref(2) === $before && $db->query('SELECT role FROM users WHERE id = 2')->fetchColumn() === 'user');
[$status] = request('POST', '/profil/preferences', ['language' => 'en'], false);
check('sans jeton CSRF : 403, rien n\'est enregistré', $status === 403 && $pref(2) === $before);
// Visiteur non connecté : AuthFilter termine le script par exit (impossible à simuler ici) ; ce cas est vérifié avec curl sur le vrai serveur.

// --- Préférences retrouvées depuis un autre navigateur (nouvelle session + nouvelle connexion) ---
$_SESSION['user_id'] = 2;
request('POST', '/profil/preferences', ['language' => 'en']); // notifications décochées
$_SESSION = [];                                                  // déconnexion : la session de ce navigateur disparaît
$visitor = $page('/');
check('déconnecté : visiteur en français', str_contains($visitor, 'Connexion') && !str_contains($visitor, 'Log out'));
request('POST', '/login', ['email' => 'alice@example.com', 'password' => 'Alice1234']);     // « autre navigateur »
check('nouvelle session : connectée', (int) ($_SESSION['user_id'] ?? 0) === 2);
$html = $page('/profil');
check('autre navigateur : langue anglaise retrouvée', str_contains($html, 'My profile') && str_contains($html, 'value="en" selected'));
check('autre navigateur : notifications désactivées retrouvées', !str_contains($html, 'type="checkbox" value="1" checked'));

// --- Base existante : l'ancienne langue et les anciennes notifications sont reprises par upgrade.php ---
$old = new PDO('sqlite::memory:');
$old->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password_hash TEXT, language TEXT NOT NULL DEFAULT 'fr', notifications INTEGER NOT NULL DEFAULT 1)");
$old->exec("INSERT INTO users (id, name, email, password_hash, language, notifications) VALUES (1, 'A', 'a@x.mg', 'x', 'en', 0), (2, 'B', 'b@x.mg', 'x', 'xx', 1)");
$added = (require $appDir . '/database/upgrade.php')($old);
check('upgrade : table créée', in_array('table user_preferences', $added, true));
check('upgrade : valeurs reprises, langue inconnue ramenée à fr',
    $old->query('SELECT user_id, language, notifications_enabled FROM user_preferences ORDER BY user_id')->fetchAll(PDO::FETCH_NUM) === [[1, 'en', 0], [2, 'fr', 1]]);
check('upgrade : sans effet au second passage', (require $appDir . '/database/upgrade.php')($old) === []);

// --- Les deux langues ont les mêmes clés ---
$fr = require $appDir . '/lang/fr.php';
$en = require $appDir . '/lang/en.php';
check('fr.php et en.php : mêmes clés', array_keys($fr) === array_keys($en) || (array_diff_key($fr, $en) === [] && array_diff_key($en, $fr) === []));

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures ÉCHEC(S).\n";
exit($failures === 0 ? 0 : 1);
