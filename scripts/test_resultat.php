<?php
declare(strict_types=1);
/** Tests de la mise en forme du résultat, de l'échappement et des pages (mode démo), sans base ni API. Usage : php scripts/test_resultat.php */
require __DIR__ . '/lib/web.php';
require __DIR__ . '/lib/donnees_fictives.php';
$ok = 0; $ko = 0;
function t(string $n, bool $b): void { global $ok, $ko; $b ? $ok++ : $ko++; echo ($b ? '  OK ' : '  KO '), $n, "\n"; }

$commune = ['nom' => 'Reims', 'departement' => 'Marne', 'code_insee' => '51454'];
$culture = ['nom' => 'Vigne (raisin de cuve)', 'seuil_gel_c' => '-2.0', 't_base_c' => '10.0', 'seuil_stress_thermique_c' => '35.0'];   // MariaDB renvoie du texte
$l = fn(string $h, $gel, int $nj) => ['horizon' => $h, 'libelle' => $h, 'jours_gel' => $gel, 'gdd' => null, 'jours_stress' => null, 'bilan_hydrique' => null,
    'nb_annees_valides' => 30, 'nb_jours_manquants' => $nj, 'verdict' => null];
$src = ['seuil_gel_c' => ['unite' => '°C', 'statut' => 'a_verifier', 'source_primaire' => 'IFV / INRAE (mention)', 'url' => null, 'date_consultation' => null]];

echo "FORME DU RÉSULTAT\n";
$r = forme_resultat($commune, $culture, 'MRI_AGCM3_2_S', [$l('reference', '62.4', 0), $l('horizon_2050', '50.1', 0)], $src);
t('différence = 2050 − référence = −12,3 (texte MariaDB converti en décimal)', abs($r['difference_jours_gel'] + 12.3) < 1e-9);
t('seuil converti en décimal : −2,0', $r['seuils']['jours_gel']['valeur'] === -2.0);
t('seuil sourcé : statut « à vérifier » et source affichée', $r['seuils']['jours_gel']['statut'] === 'à vérifier' && $r['seuils']['jours_gel']['source'] === 'IFV / INRAE (mention)');
t('seuil sans ligne de sourçage : « non sourcé », aucune source inventée', $r['seuils']['gdd']['statut'] === 'non sourcé' && $r['seuils']['gdd']['source'] === null);
t('verdict jamais renseigné', $r['verdict'] === null);
t('données complètes : pas de bandeau', $r['donnees_incompletes'] === false);
$r2 = forme_resultat($commune, $culture, 'MRI_AGCM3_2_S', [$l('reference', '62.4', 0), $l('horizon_2050', null, 40)], []);
t('jours manquants : bandeau « données incomplètes »', $r2['donnees_incompletes'] === true);
t('indicateur non calculable : différence NULL, pas 0', $r2['difference_jours_gel'] === null && $r2['horizons']['horizon_2050']['jours_gel'] === null);
t('nombre(null) = « non disponible », jamais 0', nombre(null) === 'non disponible' && nombre(11.4) === '11,4');
t('e() neutralise le HTML', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');

echo "PAGES (serveur PHP local, mode démo)\n";
$port = 8700 + random_int(0, 99);
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', dirname(__DIR__) . '/public'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, ['APP_DEMO' => '1', 'PATH' => getenv('PATH')]);
usleep(600000);
$get = function (string $path, array $opt = []) use ($port): array {
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5] + $opt]);
    $body = @file_get_contents("http://127.0.0.1:$port/$path", false, $ctx);
    preg_match('/ (\d{3}) /', $http_response_header[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), (string) $body];
};
[$c, $h] = $get('index.php');
t('accueil : 200, formulaire commune × culture, bandeau « données fictives »', $c === 200 && str_contains($h, 'name="commune"') && str_contains($h, 'name="culture"') && str_contains($h, 'DONNÉES FICTIVES'));
[$c, $h] = $get('resultat.php?commune=51454&culture=' . rawurlencode('Vigne (raisin de cuve)'));
t('résultat : 200, tableau des deux périodes et statut du seuil', $c === 200 && str_contains($h, '62,4') && str_contains($h, '50,1') && str_contains($h, 'à vérifier'));
t('résultat : phrase « jours de gel de moins », bandeau incomplet (12 jours manquants)', str_contains($h, 'de moins') && str_contains($h, 'Données incomplètes'));
[$c, $h] = $get('resultat.php?commune=' . rawurlencode('<script>') . '&culture=x');
t('commune invalide : 400, aucun script injecté', $c === 400 && !str_contains($h, '<script>alert') && str_contains($h, 'Paramètres invalides'));
[$c, $h] = $get('resultat.php');
t('paramètres absents : 400', $c === 400);
[$c, $h] = $get('effacer.php');
t('effacement en GET refusé (400)', $c === 400);
[$c, $h] = $get('effacer.php', ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => 'csrf=faux']);
t('effacement sans jeton valide refusé (400)', $c === 400);
proc_terminate($proc); proc_close($proc);

echo "\n$ok OK, $ko KO\n"; exit($ko === 0 ? 0 : 1);
