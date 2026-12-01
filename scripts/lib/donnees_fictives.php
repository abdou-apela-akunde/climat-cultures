<?php
declare(strict_types=1);
/**
 * Données FICTIVES pour développer l'interface sans base ni API (DEV-B).
 * Activées seulement avec APP_DEMO=1 dans l'environnement ; les pages affichent alors un bandeau « données fictives ».
 */
function communes_fictives(): array
{
    return [['code_insee' => '51454', 'nom' => 'Reims', 'departement' => 'Marne'],
            ['code_insee' => '75056', 'nom' => 'Paris', 'departement' => 'Paris'],
            ['code_insee' => '05023', 'nom' => 'Briançon', 'departement' => 'Hautes-Alpes']];
}
function cultures_fictives(): array { return ["Blé tendre d'hiver", 'Maïs grain', 'Vigne (raisin de cuve)']; }

function resultat_fictif(string $codeInsee, string $culture): array
{
    $commune = ['nom' => 'Reims', 'departement' => 'Marne', 'code_insee' => $codeInsee];
    foreach (communes_fictives() as $c) { if ($c['code_insee'] === $codeInsee) { $commune = $c; } }
    $lignes = [
        ['horizon' => 'reference', 'libelle' => 'Période de référence (1990-2019)', 'jours_gel' => 62.4, 'gdd' => null, 'jours_stress' => null,
         'bilan_hydrique' => null, 'nb_annees_valides' => 30, 'nb_jours_manquants' => 0, 'verdict' => null],
        ['horizon' => 'horizon_2050', 'libelle' => 'Horizon 2050 (2020-2049)', 'jours_gel' => 50.1, 'gdd' => null, 'jours_stress' => null,
         'bilan_hydrique' => null, 'nb_annees_valides' => 29, 'nb_jours_manquants' => 12, 'verdict' => null],
    ];
    $cultureRow = ['nom' => $culture, 'seuil_gel_c' => -2.0, 't_base_c' => 10.0, 'seuil_stress_thermique_c' => 35.0];
    $sources = ['seuil_gel_c' => ['unite' => '°C', 'statut' => 'a_verifier', 'source_primaire' => 'DONNÉE FICTIVE (démonstration)',
                                  'url' => null, 'date_consultation' => null]];
    return forme_resultat($commune, $cultureRow, 'MRI_AGCM3_2_S', $lignes, $sources);
}
