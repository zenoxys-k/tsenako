<?php
/** Outils communs aux tests : base en mémoire et requêtes passant par les vraies routes. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { exit('CLI only'); }

$appDir = dirname(__DIR__);
require $appDir . '/../vendor/autoload.php';
require $appDir . '/utils/helpers.php';
spl_autoload_register(static function (string $class) use ($appDir): void {
    $file = $appDir . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (str_starts_with($class, 'app\\') && is_file($file)) {
        require $file;
    }
});

ob_start(); // évite « headers already sent » pendant les requêtes simulées
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
session_start();

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec(file_get_contents($appDir . '/database/schema.sql'));
/** Exécute une requête et renvoie [statut, HTML]. */
function request(string $method, string $url, array $data = [], bool $csrf = true): array
{
    global $db, $appDir;
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $url;
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    parse_str((string) parse_url($url, PHP_URL_QUERY), $_GET);
    $_POST = $method === 'POST' && $csrf ? $data + ['_csrf' => \app\utils\Csrf::token()] : $data;

    $app = new \flight\Engine();
    $app->set('flight.views.path', $appDir . '/views');
    $app->set('flight.base_url', '/');
    $app->set('app_url', 'http://localhost');
    $app->set('csp_nonce', 'test');
    $app->map('db', static fn () => $db);
    $router = $app->router();
    require $appDir . '/config/routes.php';

    ob_start();
    $app->start();
    $html = (string) ob_get_clean();
    $GLOBALS['lastLocation'] = $app->response()->getHeaders()['Location'] ?? null; // où la réponse redirige, s'il y a lieu
    return [$app->response()->status(), $html];
}

$failures = 0;
function check(string $label, bool $ok): void
{
    global $failures;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'OK    ' : 'ÉCHEC ') . $label . "\n";
}
