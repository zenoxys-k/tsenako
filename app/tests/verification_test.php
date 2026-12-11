<?php
/**
 * Tests de la vérification d'e-mail, par les vraies routes, sur une base en mémoire.
 *   php app/tests/verification_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

// Les e-mails de test ne doivent pas rester dans le journal.
$mailLog = $appDir . '/log/mails.log';
$mailBackup = is_file($mailLog) ? file_get_contents($mailLog) : null;
register_shutdown_function(static function () use ($mailLog, $mailBackup): void {
    $mailBackup === null ? @unlink($mailLog) : file_put_contents($mailLog, $mailBackup);
});
file_put_contents($mailLog, '');

function user(): array
{
    global $db;
    return $db->query('SELECT * FROM users WHERE id = 1')->fetch();
}

/** Dernier lien de vérification envoyé : [destinataire, jeton]. */
function lastLink(): array
{
    global $mailLog;
    preg_match_all('#À : (\S+) \|[^\n]*\n[^\[]*?/verification/([a-f0-9]{64})#', (string) file_get_contents($mailLog), $m, PREG_SET_ORDER);
    return $m ? [end($m)[1], end($m)[2]] : ['', ''];
}

function changeEmail(string $email): void
{
    request('POST', '/profil', ['name' => 'Alice', 'email' => $email, 'password' => 'Motdepasse1']);
}

request('POST', '/register', ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'Motdepasse1', 'password_confirm' => 'Motdepasse1']);
check('champ de suivi vide à l\'inscription', user()['email_verified_at'] === null);
[$to, $first] = lastLink();
check('lien envoyé à l\'inscription', $to === 'alice@example.com');

$_SESSION['user_id'] = 1;
request('POST', '/verification/renvoyer');
[, $second] = lastLink();
check('renvoi : nouveau lien', $second !== $first);
request('POST', "/verification/$first");
check('l\'ancien lien ne marche plus', user()['email_verified_at'] === null);

// Toutes les routes POST protégées, sauf le profil : aucune ne doit écrire.
check('consultation autorisée', request('GET', '/produits')[0] === 200);
preg_match_all('#->post\(\'(/(?:produits|corbeille|categories|commandes)[^\']*)\'#', file_get_contents($appDir . '/config/routes.php'), $m);
$db->exec("UPDATE users SET role = 'admin' WHERE id = 1"); // la règle vaut aussi pour les administrateurs
foreach ($m[1] as $route) {
    $url = preg_replace('#@id:\[0-9\]\+#', '1', $route);
    unset($_SESSION['flashes']);
    request('POST', $url, ['name' => 'X', 'status' => 'validated']);
    check("bloqué : $url", str_contains($_SESSION['flashes'][0]['message'] ?? '', 'confirmez d’abord'));
}

request('POST', "/verification/$second");
check('adresse confirmée', user()['email_verified_at'] !== null);
request('POST', '/commandes');
check('commande possible après confirmation', (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 1);

// Changement d'adresse.
changeEmail('neuve@example.com');
[$to, $token] = lastLink();
check('lien envoyé à la nouvelle adresse', $to === 'neuve@example.com');
check('ancienne adresse conservée et toujours confirmée', user()['email'] === 'alice@example.com' && user()['email_verified_at'] !== null);
request('POST', '/verification/renvoyer');
[$to, $token] = lastLink();
check('renvoi vers la nouvelle adresse', $to === 'neuve@example.com');
request('POST', "/verification/$token");
check('remplacée après confirmation', user()['email'] === 'neuve@example.com' && user()['pending_email'] === null);

changeEmail('autre@example.com');
[, $token] = lastLink();
request('POST', '/profil/email/annuler');
request('POST', "/verification/$token");
check('annulation : le lien ne marche plus', user()['email'] === 'neuve@example.com' && user()['pending_email'] === null);

changeEmail('intrus@example.com');
[, $token] = lastLink();
request('POST', '/profil/mot-de-passe', ['current_password' => 'Motdepasse1', 'new_password' => 'Motdepasse2', 'new_password_confirm' => 'Motdepasse2']);
request('POST', "/verification/$token");
check('changer le mot de passe annule la demande', user()['email'] === 'neuve@example.com' && user()['pending_email'] === null);

request('POST', '/profil', ['name' => 'Alice', 'email' => 'prise@example.com', 'password' => 'Motdepasse2']);
[, $token] = lastLink();
$db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (2, 'Bob', 'prise@example.com', 'x')");
request('POST', "/verification/$token");
check('adresse prise entre-temps : pas de remplacement', user()['email'] === 'neuve@example.com');

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures échec(s).\n";
exit($failures === 0 ? 0 : 1);
