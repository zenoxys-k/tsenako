<?php
/**
 * Initialise la base SQLite à partir de schema.sql (+ seed.sql).
 *
 *   php app/database/init_db.php           -> crée les tables manquantes + données de démo
 *   php app/database/init_db.php --fresh   -> supprime la base puis tout recrée
 *   php app/database/init_db.php --no-seed -> sans données de démo
 */
if (PHP_SAPI !== 'cli') { exit('CLI only'); }

$dbFile = __DIR__ . '/../database.sqlite';
$args   = $argv ?? [];

if (in_array('--fresh', $args, true) && file_exists($dbFile)) {
    unlink($dbFile);
    echo "Base supprimée.\n";
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
echo "Schéma appliqué (schema.sql).\n";

// Mise à niveau d'une base existante : CREATE TABLE IF NOT EXISTS n'ajoute pas les nouvelles colonnes.
if ((require __DIR__ . '/upgrade.php')($pdo)) {
    echo "Base mise à niveau (colonnes ou tables ajoutées).\n";
}

if (!in_array('--no-seed', $args, true)) {
    $alreadySeeded = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    if ($alreadySeeded) {
        echo "Données déjà présentes : seed.sql ignoré (utilise --fresh pour repartir de zéro).\n";
    } else {
        $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
        echo "Données de démo insérées (seed.sql).\n";
    }
}
echo "Terminé : " . realpath($dbFile) . "\n";
