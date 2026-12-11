<?php
/**
 * Tests de la réinitialisation du mot de passe, par les vraies routes, sur une base en mémoire.
 *   php app/tests/reset_test.php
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

$db->prepare('INSERT INTO users (id, name, email, password_hash) VALUES (2, ?, ?, ?)')
    ->execute(['Utilisateur', 'user@example.com', password_hash('User1234!', PASSWORD_DEFAULT)]);

function links(): array
{
    global $mailLog;
    preg_match_all('#/reinitialiser/([a-f0-9]{64})#', (string) file_get_contents($mailLog), $m);
    return $m[1];
}

function ask(string $email): array
{
    unset($_SESSION['flashes']);
    [$status] = request('POST', '/mot-de-passe-oublie', ['email' => $email]);
    return [$status, $_SESSION['flashes'] ?? []];
}

function passwordIs(string $password): bool
{
    global $db;
    return password_verify($password, $db->query('SELECT password_hash FROM users WHERE id = 2')->fetchColumn());
}

check('page de demande affichée', request('GET', '/mot-de-passe-oublie')[0] === 200);

$known = ask('user@example.com');
check('un lien est envoyé (journal)', count(links()) === 1);
check('même réponse pour un compte inexistant', ask('inconnu@example.com') === $known && count(links()) === 1);

$token = links()[0];
$row = $db->query('SELECT * FROM user_tokens')->fetch();
check('seule l\'empreinte est stockée', $row['token_hash'] === hash('sha256', $token));
check('expiration dans 1 heure', abs(strtotime($row['expires_at'] . ' UTC') - time() - 3600) < 5);
check('page de nouveau mot de passe affichée', str_contains(request('GET', "/reinitialiser/$token")[1], 'name="new_password"'));

$new = ['new_password' => 'Nouveau123', 'new_password_confirm' => 'Nouveau123'];
request('POST', "/reinitialiser/$token", $new);
check('mot de passe changé', passwordIs('Nouveau123'));
request('POST', "/reinitialiser/$token", ['new_password' => 'Encore123', 'new_password_confirm' => 'Encore123']);
check('jeton à usage unique', passwordIs('Nouveau123'));

ask('user@example.com');
$db->exec("UPDATE user_tokens SET expires_at = datetime('now', '-1 second') WHERE used_at IS NULL");
request('POST', '/reinitialiser/' . links()[1], ['new_password' => 'Expire123', 'new_password_confirm' => 'Expire123']);
check('jeton expiré refusé', passwordIs('Nouveau123'));

// Limite par adresse : 2 demandes déjà faites pour user@example.com.
ask('user@example.com');
$blocked = ask('USER@example.com');
check('4e demande : aucun e-mail', count(links()) === 3);
check('4e demande : même réponse', $blocked === $known);

$db->exec("UPDATE password_reset_requests SET requested_at = datetime('now', '-61 minutes')");
ask('user@example.com');
check('nouvelle demande possible après 60 minutes', count(links()) === 4);

// Limite par IP.
$db->exec('DELETE FROM password_reset_requests');
for ($i = 0; $i < 10; $i++) {
    ask("x$i@example.com");
}
ask('user@example.com');
check('11e demande de la même IP : aucun e-mail', count(links()) === 4);

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures échec(s).\n";
exit($failures === 0 ? 0 : 1);
