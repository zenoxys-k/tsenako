<?php
/**
 * Tests du profil : passent par les vraies routes, sur une base SQLite en mémoire.
 *   php app/tests/profile_test.php
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
$db->prepare('INSERT INTO users (id, name, email, password_hash) VALUES (2, ?, ?, ?)')
    ->execute(['Utilisateur', 'user@example.com', password_hash('User1234!', PASSWORD_DEFAULT)]);

function user(): array
{
    global $db;
    return $db->query('SELECT * FROM users WHERE id = 2')->fetch();
}

// Les e-mails de test ne doivent pas rester dans le journal.
$mailLog = $appDir . '/log/mails.log';
$mailBackup = is_file($mailLog) ? file_get_contents($mailLog) : null;
register_shutdown_function(static function () use ($mailLog, $mailBackup): void {
    $mailBackup === null ? @unlink($mailLog) : file_put_contents($mailLog, $mailBackup);
});

$_SESSION['user_id'] = 2;

check('la page profil s\'affiche', request('GET', '/profil')[0] === 200);

// --- Le rôle ne peut pas être modifié depuis le profil ---
$before = user();
$attempts = [
    'champ role'         => ['/profil', ['role' => 'admin']],
    'champ ROLE'         => ['/profil', ['ROLE' => 'admin']],
    'champ role[]'       => ['/profil', ['role' => ['admin']]],
    'role dans l\'URL'   => ['/profil?role=admin', []],
];
foreach ($attempts as $label => [$url, $extra]) {
    [$status] = request('POST', $url, ['name' => 'Pirate', 'email' => 'user@example.com'] + $extra);
    check("$label : refusé (422), rien n'est enregistré", $status === 422 && user() === $before);
}
[$status] = request('POST', '/profil/mot-de-passe', [
    'current_password' => 'User1234!', 'new_password' => 'Autre1234', 'new_password_confirm' => 'Autre1234', 'role' => 'admin',
]);
check('role avec le changement de mot de passe : refusé, rien n\'est enregistré', $status === 422 && user() === $before);

// --- Nom et e-mail ---
request('POST', '/profil', ['name' => 'Nouveau Nom', 'email' => 'user@example.com']);
check('le nom est modifié, le rôle reste user', user()['name'] === 'Nouveau Nom' && user()['role'] === 'user');

request('POST', '/profil', ['name' => 'X', 'email' => 'user@example.com']);
check('nom trop court refusé', user()['name'] === 'Nouveau Nom');

$before = user();
request('POST', '/profil', ['name' => 'Pirate', 'email' => 'user@example.com'], false);
check('sans jeton CSRF : rien ne change', user() === $before);

request('POST', '/profil', ['name' => 'Nouveau Nom', 'email' => 'nouveau@example.com', 'password' => 'faux']);
check('e-mail : mot de passe actuel exigé', user()['email'] === 'user@example.com');

$db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (3, 'Autre', 'pris@example.com', 'x')");
request('POST', '/profil', ['name' => 'Nouveau Nom', 'email' => 'PRIS@example.com', 'password' => 'User1234!']);
check('e-mail déjà utilisé refusé', user()['email'] === 'user@example.com');

$db->exec("UPDATE users SET email_verified_at = datetime('now') WHERE id = 2");
$db->exec("INSERT INTO user_tokens (user_id, type, token_hash, expires_at) VALUES (2, 'password_reset', 'ancien', '2999-01-01')");
request('POST', '/profil', ['name' => 'Nouveau Nom', 'email' => 'nouveau@example.com', 'password' => 'User1234!']);
check('e-mail inchangé tant que le nouveau n\'est pas confirmé', user()['email'] === 'user@example.com' && user()['pending_email'] === 'nouveau@example.com' && user()['email_verified_at'] !== null);
check('ancien lien de réinitialisation supprimé', (int) $db->query("SELECT COUNT(*) FROM user_tokens WHERE token_hash = 'ancien'")->fetchColumn() === 0);

// --- Mot de passe ---
$change = static fn (string $old, string $new, ?string $confirm = null) => request('POST', '/profil/mot-de-passe', [
    'current_password' => $old, 'new_password' => $new, 'new_password_confirm' => $confirm ?? $new,
]);
$hash = user()['password_hash'];
$change('faux', 'Autre1234');
check('ancien mot de passe faux : refusé', user()['password_hash'] === $hash);
$change('User1234!', 'court');
check('nouveau mot de passe trop faible : refusé', user()['password_hash'] === $hash);
$change('User1234!', 'Autre1234', 'Autre12345');
check('confirmation différente : refusée', user()['password_hash'] === $hash);
$change('User1234!', 'Autre1234');
check('mot de passe changé', password_verify('Autre1234', user()['password_hash']));

for ($i = 0; $i < 5; $i++) {
    $change('faux', 'Encore1234');
}
$change('Autre1234', 'Encore1234');
check('bloqué après 5 essais faux', password_verify('Autre1234', user()['password_hash']));

check('le rôle est toujours user à la fin', user()['role'] === 'user');

echo $failures === 0 ? "Tous les tests passent.\n" : "$failures échec(s).\n";
ob_end_flush();
exit($failures === 0 ? 0 : 1);
