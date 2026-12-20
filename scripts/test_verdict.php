<?php
declare(strict_types=1);
/** Tests de la comparaison de modèles et du verdict (sans base ni API). Usage : php scripts/test_verdict.php */
require __DIR__ . '/lib/OpenMeteoClient.php';
require __DIR__ . '/lib/resultat.php';
require __DIR__ . '/lib/verdict.php';
$ok = 0; $ko = 0;
function t(string $n, bool $b): void { global $ok, $ko; $b ? $ok++ : $ko++; echo ($b ? '  OK ' : '  KO '), $n, "\n"; }
$h = fn($gel, $gdd, $str, $bil) => ['jours_gel' => $gel, 'gdd' => $gdd, 'jours_stress' => $str, 'bilan_hydrique' => $bil];
$culture = ['gdd_maturite_cj' => 1600.0, 'periode_debut_mmjj' => '04-15', 'periode_fin_mmjj' => '10-15'];
$sansPeriode = ['gdd_maturite_cj' => 1600.0, 'periode_debut_mmjj' => null, 'periode_fin_mmjj' => null];

echo "FOURCHETTE\n";
t('min et max de deux valeurs', calculer_fourchette([11.3, 9.0]) === ['min' => 9.0, 'max' => 11.3, 'n' => 2]);
t('NULL ignoré, jamais traité comme 0', calculer_fourchette([null, 4.0]) === ['min' => 4.0, 'max' => 4.0, 'n' => 1]);
t('que des NULL : pas de fourchette', calculer_fourchette([null, null]) === null);

echo "SIGNAUX\n";
$s = signaux_modele($h(17.0, 3000.0, 2.0, 100.0), $h(11.3, 3300.0, 2.5, 95.0), $sansPeriode);
t('gel en baisse : pas de changement défavorable', $s[0]['indicateur'] === 'jours_gel' && $s[0]['niveau'] === 'ok');
t('stress +0,5 j : pas de changement défavorable', $s[1]['niveau'] === 'ok');
t('bilan −5 % : pas de changement défavorable', $s[2]['niveau'] === 'ok');
t('degrés-jours NON évalués sans période de végétation', count($s) === 3 && !in_array('gdd', array_column($s, 'indicateur'), true));
$s = signaux_modele($h(10.0, 1700.0, 2.0, 100.0), $h(13.0, 1700.0, 9.0, 60.0), $culture);
t('gel +3 j : défavorable', $s[0]['niveau'] === 'risque');
t('stress +7 j : défavorable', $s[1]['niveau'] === 'risque');
t('bilan −40 % : défavorable', $s[2]['niveau'] === 'risque');
t('degrés-jours ≥ besoin : pas de changement défavorable', $s[3]['indicateur'] === 'gdd' && $s[3]['niveau'] === 'ok');
$s = signaux_modele($h(10.0, 1500.0, 2.0, 100.0), $h(11.0, 1500.0, 4.0, 85.0), $culture);
t('gel +1 j, stress +2 j, bilan −15 %, gdd 94 % : à surveiller', array_column($s, 'niveau') === ['vigilance', 'vigilance', 'vigilance', 'vigilance']);
$s = signaux_modele($h(10.0, null, null, null), $h(null, null, null, null), $sansPeriode);
t('valeurs absentes : aucun signal inventé', $s === []);
$s = signaux_modele($h(1.0, null, null, 10.0), $h(1.0, null, null, -30.0), $sansPeriode);
t('bilan de référence proche de 0 : baisse absolue de 40 mm → à surveiller', end($s)['niveau'] === 'vigilance');

echo "VERDICT D'UN MODÈLE\n";
t('aucun signal : NULL', verdict_modele([]) === null);
t('que des ok : favorable', verdict_modele([['niveau' => 'ok'], ['niveau' => 'ok']]) === 'favorable');
t('une vigilance : à surveiller', verdict_modele([['niveau' => 'ok'], ['niveau' => 'vigilance']]) === 'a_surveiller');
t('un risque l\'emporte : défavorable', verdict_modele([['niveau' => 'vigilance'], ['niveau' => 'risque']]) === 'defavorable');

echo "VERDICT GLOBAL\n";
$sg = ['A' => [['indicateur' => 'jours_gel', 'niveau' => 'ok', 'texte' => 'Jours de gel : 17,0 → 11,3 par an (−5,7)']]];
$g = verdict_global(['A' => 'favorable'], $sg, false);
t('un seul modèle : verdict repris, et on dit qu\'il n\'y a pas de fourchette', $g['code'] === 'favorable' && str_contains(implode(' ', $g['justification']), 'Un seul modèle'));
t('seuils non vérifiés : indicatif', $g['indicatif'] === true);
$g = verdict_global(['A' => 'favorable', 'B' => 'favorable'], ['A' => $sg['A'], 'B' => $sg['A']], true);
t('deux modèles d\'accord : verdict commun, non indicatif', $g['code'] === 'favorable' && $g['accord_modeles'] === true && $g['indicatif'] === false);
$g = verdict_global(['A' => 'favorable', 'B' => 'defavorable'], ['A' => $sg['A'], 'B' => $sg['A']], true);
t('désaccord : le plus prudent (défavorable), et on le dit', $g['code'] === 'defavorable' && $g['accord_modeles'] === false && str_contains(implode(' ', $g['justification']), 'ne concluent pas'));
$g = verdict_global(['A' => 'favorable', 'B' => 'a_surveiller'], ['A' => $sg['A'], 'B' => $sg['A']], true);
t('désaccord favorable / à surveiller : à surveiller', $g['code'] === 'a_surveiller' && $g['accord_modeles'] === false);
$g = verdict_global(['A' => 'favorable', 'B' => null], ['A' => $sg['A'], 'B' => []], true);
t('un modèle sans verdict : pas de verdict annoncé (contrat 1.2.0)', $g['code'] === null && $g['libelle'] === 'Non évaluable');
$g = verdict_global(['A' => null], ['A' => []], true);
t('rien d\'évaluable : pas de verdict', $g['code'] === null && $g['libelle'] === 'Non évaluable');
t('rien d\'évaluable : la justification le dit', str_contains($g['justification'][0], 'Aucun indicateur'));

echo "MESSAGES D'ERREUR\n";
$m = message_erreur_api(new QuotaDepasse('https://api?apikey=SECRET'));
t('quota : message clair sans l\'adresse ni la clé', str_contains($m, 'limite') && !str_contains($m, 'SECRET') && !str_contains($m, 'http'));
t('API indisponible', str_contains(message_erreur_api(new ApiIndisponible('x')), 'ne répond pas'));
t('données vides', str_contains(message_erreur_api(new DonneesVides('x')), 'pas de données'));
t('erreur inconnue : message générique', str_contains(message_erreur_api(new RuntimeException('mot de passe')), 'indisponible') && !str_contains(message_erreur_api(new RuntimeException('mot de passe')), 'mot de passe'));

echo "\n$ok OK, $ko KO\n";
exit($ko === 0 ? 0 : 1);
