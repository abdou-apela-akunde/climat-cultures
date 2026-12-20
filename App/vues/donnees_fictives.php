<?php
// Données fictives pour construire les écrans.
// A remplacer par la vraie fonction de DEV-A au moment de l'intégration.
// La forme du tableau suit le contrat entre DEV-A et DEV-B.

// Tant que ce fichier est inclus, les pages affichent la mention « fictif »
define('DONNEES_FICTIVES', true);

// Liste des communes proposées (les 16 communes de la base)
function fictif_communes(): array
{
    return [
        ['code_insee' => '59350', 'nom' => 'Lille', 'departement' => 'Nord'],
        ['code_insee' => '29019', 'nom' => 'Brest', 'departement' => 'Finistère'],
        ['code_insee' => '35238', 'nom' => 'Rennes', 'departement' => 'Ille-et-Vilaine'],
        ['code_insee' => '51454', 'nom' => 'Reims', 'departement' => 'Marne'],
        ['code_insee' => '75056', 'nom' => 'Paris', 'departement' => 'Paris'],
        ['code_insee' => '45234', 'nom' => 'Orléans', 'departement' => 'Loiret'],
        ['code_insee' => '67482', 'nom' => 'Strasbourg', 'departement' => 'Bas-Rhin'],
        ['code_insee' => '54395', 'nom' => 'Nancy', 'departement' => 'Meurthe-et-Moselle'],
        ['code_insee' => '21231', 'nom' => 'Dijon', 'departement' => "Côte-d'Or"],
        ['code_insee' => '63113', 'nom' => 'Clermont-Ferrand', 'departement' => 'Puy-de-Dôme'],
        ['code_insee' => '69123', 'nom' => 'Lyon', 'departement' => 'Rhône'],
        ['code_insee' => '33063', 'nom' => 'Bordeaux', 'departement' => 'Gironde'],
        ['code_insee' => '31555', 'nom' => 'Toulouse', 'departement' => 'Haute-Garonne'],
        ['code_insee' => '84007', 'nom' => 'Avignon', 'departement' => 'Vaucluse'],
        ['code_insee' => '34172', 'nom' => 'Montpellier', 'departement' => 'Hérault'],
        ['code_insee' => '05023', 'nom' => 'Briançon', 'departement' => 'Hautes-Alpes'],
    ];
}

// Liste des cultures proposées (les trois cultures du MVP)
function fictif_cultures(): array
{
    return [
        ['nom' => "Blé tendre d'hiver"],
        ['nom' => 'Maïs grain'],
        ['nom' => 'Vigne (raisin de cuve)'],
    ];
}

// Seuils par culture (valeurs de la base, non validées).
// La source ne couvre pas tous les seuils : ceux qu'elle ne couvre pas sont « non sourcé ».
function fictif_seuils(string $culture): array
{
    $valeurs = [
        "Blé tendre d'hiver" => ['gel' => -4, 'base' => 0, 'stress' => 30, 'source' => 'ARVALIS (mention pour t_base, autres paramètres à compléter)', 'couvre' => ['gdd']],
        'Maïs grain' => ['gel' => 0, 'base' => 6, 'stress' => 35, 'source' => 'ARVALIS (mention pour t_base et GDD, autres paramètres à compléter)', 'couvre' => ['gdd']],
        'Vigne (raisin de cuve)' => ['gel' => -2, 'base' => 10, 'stress' => 35, 'source' => 'IFV / INRAE (mention pour le seuil de gel)', 'couvre' => ['jours_gel']],
    ];
    $v = $valeurs[$culture] ?? ['gel' => null, 'base' => null, 'stress' => null, 'source' => null, 'couvre' => []];
    $seuils = [];
    foreach (['jours_gel' => 'gel', 'gdd' => 'base', 'jours_stress' => 'stress'] as $cle => $champ) {
        // Le seuil de gel garde la source de la culture, comme au sprint 1
        $source = ($cle === 'jours_gel' || in_array($cle, $v['couvre'], true)) ? $v['source'] : null;
        $seuils[$cle] = [
            'valeur' => $v[$champ],
            'unite' => '°C',
            'statut' => $source === null ? 'non sourcé' : 'à vérifier',
            'source' => $source,
        ];
    }
    return $seuils;
}

// Seuil de gel seul (clé « seuil » du sprint 1)
function fictif_seuil(string $culture): array
{
    return fictif_seuils($culture)['jours_gel'];
}

// Fourchette {min, max, n} d'une liste de valeurs, ou null si aucune valeur
function fictif_fourchette(array $valeurs): ?array
{
    $valeurs = array_values(array_filter($valeurs, fn($v) => $v !== null));
    if (count($valeurs) === 0) {
        return null;
    }
    return ['min' => min($valeurs), 'max' => max($valeurs), 'n' => count($valeurs)];
}

// Moyenne d'une liste de valeurs, ou null si aucune valeur
function fictif_moyenne(array $valeurs)
{
    $valeurs = array_filter($valeurs, fn($v) => $v !== null);
    if (count($valeurs) === 0) {
        return null;
    }
    return round(array_sum($valeurs) / count($valeurs), 1);
}

// Résultat fictif pour un couple commune x culture.
// Renvoie null si la commune ou la culture est inconnue.
function fictif_resultat(string $codeInsee, string $nomCulture): ?array
{
    $commune = null;
    foreach (fictif_communes() as $i => $c) {
        if ($c['code_insee'] === $codeInsee) {
            $commune = $c;
            $rang = $i;
        }
    }
    $culture = null;
    foreach (fictif_cultures() as $j => $c) {
        if ($c['nom'] === $nomCulture) {
            $culture = $c;
            $rangCulture = $j;
        }
    }
    if ($commune === null || $culture === null) {
        return null;
    }

    // Valeurs inventées mais stables : elles dépendent seulement de la commune et de la culture
    $gelRef = 20 + (($rang * 7 + $rangCulture * 5) % 30);
    $gelFutur = $gelRef - (6 + ($rang + $rangCulture) % 9);
    $gddRef = 1500 + $rang * 40 - $rangCulture * 300;
    $stressRef = 2 + $rang % 8;
    $bilanRef = -150 - $rang * 15;
    $manquantsRef = 0;
    $manquantsFutur = 0;

    // Cas de la maquette : Reims, blé tendre, 30 puis 18 jours, 12 jours manquants
    if ($codeInsee === '51454' && $rangCulture === 0) {
        $gelRef = 30;
        $gelFutur = 18;
        $manquantsFutur = 12;
    }

    // Deux modèles : le second voit un peu moins de gel et un peu plus de chaleur
    $modeles = [];
    foreach (['MRI_AGCM3_2_S' => 0, 'CMCC_CM2_VHR4' => 1] as $nom => $k) {
        $futur = [
            'jours_gel' => $gelFutur === null ? null : $gelFutur - 3 * $k,
            'gdd' => $gddRef + 180 + 90 * $k,
            'jours_stress' => $stressRef + 4 + 3 * $k,
            'bilan_hydrique' => $bilanRef - 60 - 40 * $k,
        ];
        $modeles[] = [
            'nom' => $nom,
            'periodes' => [
                'reference' => [
                    'jours_gel' => $gelRef + $k,
                    'gdd' => $gddRef + 20 * $k,
                    'jours_stress' => $stressRef + $k,
                    'bilan_hydrique' => $bilanRef - 10 * $k,
                ],
                'horizon_2050' => $futur,
            ],
            'verdict' => $k === 0 ? 'favorable' : 'a_surveiller',
        ];
    }

    // Cas pour tester une valeur absente : Briançon, vigne (le bilan hydrique manque aussi)
    if ($codeInsee === '05023' && $rangCulture === 2) {
        $gelFutur = null;
        $manquantsFutur = 410;
        foreach ($modeles as $m => $modele) {
            $modeles[$m]['periodes']['horizon_2050']['jours_gel'] = null;
            $modeles[$m]['periodes']['horizon_2050']['bilan_hydrique'] = null;
        }
    }

    // Moyenne et fourchette des modèles pour chaque indicateur
    $indicateurs = ['jours_gel', 'gdd', 'jours_stress', 'bilan_hydrique'];
    $moyennes = [];
    $fourchette = [];
    foreach ($indicateurs as $ind) {
        $diffs = [];
        foreach (['reference', 'horizon_2050'] as $per) {
            $liste = array_map(fn($m) => $m['periodes'][$per][$ind], $modeles);
            $moyennes[$per][$ind] = fictif_moyenne($liste);
            $fourchette[$ind][$per] = fictif_fourchette($liste);
        }
        foreach ($modeles as $m) {
            $a = $m['periodes']['reference'][$ind];
            $b = $m['periodes']['horizon_2050'][$ind];
            $diffs[] = ($a === null || $b === null) ? null : $b - $a;
        }
        $fourchette[$ind]['difference'] = fictif_fourchette($diffs);
    }

    // Erreur d'un troisième modèle, pour tester l'affichage : Strasbourg
    $erreurs = [];
    if ($codeInsee === '67482') {
        $erreurs['EC_Earth3P_HR'] = "Ce modèle n'a renvoyé aucune valeur pour cette commune.";
    }

    $ref = $moyennes['reference'];
    $fut = $moyennes['horizon_2050'];

    return [
        'commune' => $commune,
        'culture' => $culture,
        'periodes' => [
            'reference' => [
                'libelle' => 'Période de référence (1990-2019)',
                'jours_gel' => $ref['jours_gel'],
                'gdd' => $ref['gdd'],
                'jours_stress' => $ref['jours_stress'],
                'bilan_hydrique' => $ref['bilan_hydrique'],
                'nb_annees_valides' => 30,
                'nb_jours_manquants' => $manquantsRef,
            ],
            'horizon_2050' => [
                'libelle' => 'Horizon 2050 (2020-2049)',
                'jours_gel' => $fut['jours_gel'],
                'gdd' => $fut['gdd'],
                'jours_stress' => $fut['jours_stress'],
                'bilan_hydrique' => $fut['bilan_hydrique'],
                'nb_annees_valides' => $gelFutur === null ? 0 : 30,
                'nb_jours_manquants' => $manquantsFutur,
            ],
        ],
        'difference_jours_gel' => ($ref['jours_gel'] === null || $fut['jours_gel'] === null) ? null : round($fut['jours_gel'] - $ref['jours_gel'], 1),
        'donnees_incompletes' => ($manquantsRef + $manquantsFutur) > 0,
        'seuil' => fictif_seuil($nomCulture),
        'verdict' => null,
        'nb_modeles' => count($modeles),
        'modeles' => $modeles,
        'fourchette' => $fourchette,
        'seuils' => fictif_seuils($nomCulture),
        'verdict_detail' => [
            'code' => 'a_surveiller',
            'libelle' => 'À surveiller',
            'indicatif' => true,
            'accord_modeles' => false,
            'justification' => [
                'Moins de jours de gel à l\'horizon 2050 selon les deux modèles.',
                'Plus de jours de forte chaleur, surtout avec le second modèle.',
                'Le bilan hydrique baisse : la culture pourrait manquer d\'eau en été.',
            ],
        ],
        'erreurs_modeles' => $erreurs,
    ];
}
