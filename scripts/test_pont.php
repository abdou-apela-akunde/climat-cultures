<?php
declare(strict_types=1);
/** Tests du pont DEV-A → vues DEV-B : traduction de la forme, vue de résultat réelle, pages en mode démo et sans base. Sans base ni API. Usage : php scripts/test_pont.php */
require __DIR__ . '/lib/pont_vues.php';
$racine = dirname(__DIR__);
require $racine . '/App/vues/outils.php';   // e() et nombre() de DEV-B : ne doivent pas entrer en conflit avec les fonctions de DEV-A
$ok = 0; $ko = 0;
function t(string $n, bool $b): void { global $ok, $ko; $b ? $ok++ : $ko++; echo ($b ? '  OK ' : '  KO '), $n, "\n"; }

$l = fn(string $h, $gel, int $nj) => ['horizon' => $h, 'libelle' => $h, 'jours_gel' => $gel, 'gdd' => null, 'jours_stress' => null, 'bilan_hydrique' => null,
    'nb_annees_valides' => 30, 'nb_jours_manquants' => $nj, 'verdict' => null];
$commune = ['nom' => 'Reims', 'departement' => 'Marne', 'code_insee' => '51454'];
$culture = ['nom' => 'Vigne (raisin de cuve)', 'seuil_gel_c' => '-2.0', 't_base_c' => null, 'seuil_stress_thermique_c' => null];
$src = ['seuil_gel_c' => ['unite' => '°C', 'statut' => 'a_verifier', 'source_primaire' => 'IFV / INRAE (mention)', 'url' => null, 'date_consultation' => null]];

echo "TRADUCTION DE LA FORME\n";
$d = adapter_resultat(forme_resultat($commune, $culture, 'MRI_AGCM3_2_S', [$l('reference', '16.7', 0), $l('horizon_2050', '11.3', 0)], $src));
t('culture = {nom}', $d['culture'] === ['nom' => 'Vigne (raisin de cuve)']);
t('périodes reference et horizon_2050', isset($d['periodes']['reference'], $d['periodes']['horizon_2050']));
t('jours de gel convertis en décimal (16,7 et 11,3)', $d['periodes']['reference']['jours_gel'] === 16.7 && $d['periodes']['horizon_2050']['jours_gel'] === 11.3);
t('seuil de gel : −2, « à vérifier », source affichée', $d['seuil']['valeur'] === -2.0 && $d['seuil']['statut'] === 'à vérifier' && $d['seuil']['source'] === 'IFV / INRAE (mention)');
t('verdict NULL', $d['verdict'] === null);
$d2 = adapter_resultat(forme_resultat($commune, $culture, 'M', [$l('reference', '16.7', 0), $l('horizon_2050', null, 40)], []));
t('valeur absente : NULL conservé (jamais 0), bandeau incomplet, seuil non sourcé', $d2['periodes']['horizon_2050']['jours_gel'] === null && $d2['donnees_incompletes'] === true && $d2['seuil']['statut'] === 'non sourcé');
t('affichage : NULL → « non disponible »', nombre($d2['periodes']['horizon_2050']['jours_gel']) === 'non disponible');

echo "VUE DE RÉSULTAT RÉELLE (DEV-B)\n";
$donnees = $d; $csrf = 'x'; $vues = $racine . '/App/vues';
ob_start(); include $vues . '/resultat.php'; $html = ob_get_clean();
t('la vue affiche commune, culture, seuil et statut', str_contains($html, 'Reims') && str_contains($html, 'Vigne') && str_contains($html, 'à vérifier'));
t('aucun avertissement PHP', !preg_match('/Warning|Notice|Fatal|Deprecated/', $html));

echo "PAGES (serveur PHP local)\n";
$php = escapeshellarg(PHP_BINARY);
$serveur = function (array $env, int $port) use ($php, $racine) {
    $e = ''; foreach ($env as $k => $v) { $e .= "$k=" . escapeshellarg($v) . ' '; }
    return proc_open("$e$php -S 127.0.0.1:$port -t " . escapeshellarg($racine . '/App/public'), [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $p);
};
$code = function (int $port, string $chemin): int {
    $h = @get_headers("http://127.0.0.1:$port/index.php?$chemin"); return $h ? (int) substr($h[0], 9, 3) : 0;
};
$p1 = $serveur(['APP_DEMO' => '1'], 8791);
$p2 = $serveur(['DB_HOST' => '127.0.0.1:1', 'DB_NAME' => 'x', 'DB_USER' => 'x', 'DB_PASS' => 'x'], 8792);
usleep(800000);
t('démo : accueil 200', $code(8791, '') === 200);
t('démo : sélection 200', $code(8791, 'page=selection') === 200);
t('démo : résultat valide 200', $code(8791, 'page=resultat&commune=51454&culture=' . rawurlencode('Vigne (raisin de cuve)')) === 200);
t('démo : paramètres invalides 400', $code(8791, 'page=resultat&commune=xx&culture=') === 400);
t('effacement en GET refusé (400)', $code(8791, 'page=effacer') === 400);
t('sans base : sélection 503', $code(8792, 'page=selection') === 503);
t('sans base : résultat 503', $code(8792, 'page=resultat&commune=51454&culture=Vigne') === 503);
foreach ([$p1, $p2] as $p) { if (is_resource($p)) { proc_terminate($p); proc_close($p); } }

echo "\n$ok OK, $ko KO\n";
exit($ko === 0 ? 0 : 1);
