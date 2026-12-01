<?php
declare(strict_types=1);
/**
 * Exporte la série journalière d'une commune sur une période, au format du flux A (CSV), pour la vérifier à la main.
 * Usage : php scripts/exporter_serie.php --commune=51454 --debut=2020 --fin=2049 [--modele=MRI_AGCM3_2_S] [--sortie=serie_2020_2049.csv]
 * Sans --sortie, le CSV est écrit sur la sortie standard. Le cache évite de refaire l'appel déjà réussi.
 */
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/OpenMeteoClient.php';
require __DIR__ . '/lib/export.php';

$o = ['modele' => 'MRI_AGCM3_2_S'];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--(\w+)=(.*)$/', $a, $m)) { $o[$m[1]] = $m[2]; } }
foreach (['commune', 'debut', 'fin'] as $k) { if (empty($o[$k])) { fwrite(STDERR, "Option --$k manquante.\n"); exit(2); } }
foreach (['.env', '../.env'] as $f) { charger_env(__DIR__ . '/../' . $f); }
charger_env(dirname(__DIR__, 3) . '/.env');   // ~/.env quand le dépôt est dans ~/www/
$cle = (string) getenv('OPENMETEO_API_KEY');
if ($cle === '') { fwrite(STDERR, "OPENMETEO_API_KEY absente de l'environnement.\n"); exit(2); }

$q = connexion_bdd()->prepare('SELECT latitude, longitude FROM Dim_Commune WHERE code_insee = ?');
$q->execute([$o['commune']]);
$c = $q->fetch(PDO::FETCH_ASSOC);
if (!$c) { fwrite(STDERR, "Commune inconnue : {$o['commune']}\n"); exit(1); }
try {
    $lignes = (new OpenMeteoClient($cle, sys_get_temp_dir() . '/cache_openmeteo'))
        ->serie($o['commune'], (float) $c['latitude'], (float) $c['longitude'], $o['modele'], (int) $o['debut'], (int) $o['fin']);
} catch (ApiException | InvalidArgumentException $e) { fwrite(STDERR, get_class($e) . ' : ' . $e->getMessage() . "\n"); exit(1); }
$flux = isset($o['sortie']) ? fopen($o['sortie'], 'w') : STDOUT;
$n = ecrire_csv_serie($lignes, $flux);
fwrite(STDERR, "$n ligne(s) écrite(s)" . (isset($o['sortie']) ? " dans {$o['sortie']}" : '') . "\n");
