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

// Seuils de gel par culture (valeurs de la base, non validées)
function fictif_seuil(string $culture): array
{
    $seuils = [
        "Blé tendre d'hiver" => ['valeur' => -4, 'source' => 'ARVALIS (mention pour t_base, autres paramètres à compléter)'],
        'Maïs grain' => ['valeur' => 0, 'source' => 'ARVALIS (mention pour t_base et GDD, autres paramètres à compléter)'],
        'Vigne (raisin de cuve)' => ['valeur' => -2, 'source' => 'IFV / INRAE (mention pour le seuil de gel)'],
    ];
    $s = $seuils[$culture] ?? ['valeur' => null, 'source' => null];
    return [
        'valeur' => $s['valeur'],
        'unite' => '°C',
        'statut' => $s['source'] === null ? 'non sourcé' : 'à vérifier',
        'source' => $s['source'],
    ];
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
    $manquantsRef = 0;
    $manquantsFutur = 0;

    // Cas de la maquette : Reims, blé tendre, 30 puis 18 jours, 12 jours manquants
    if ($codeInsee === '51454' && $rangCulture === 0) {
        $gelRef = 30;
        $gelFutur = 18;
        $manquantsFutur = 12;
    }

    // Cas pour tester l'affichage d'une valeur absente : Briançon, vigne
    if ($codeInsee === '05023' && $rangCulture === 2) {
        $gelFutur = null;
        $manquantsFutur = 410;
    }

    return [
        'commune' => $commune,
        'culture' => $culture,
        'periodes' => [
            'reference' => [
                'libelle' => 'Période de référence (1990-2019)',
                'jours_gel' => $gelRef,
                'nb_annees_valides' => 30,
                'nb_jours_manquants' => $manquantsRef,
            ],
            'horizon_2050' => [
                'libelle' => 'Horizon 2050 (2020-2049)',
                'jours_gel' => $gelFutur,
                'nb_annees_valides' => $gelFutur === null ? 0 : 30,
                'nb_jours_manquants' => $manquantsFutur,
            ],
        ],
        'difference_jours_gel' => ($gelRef === null || $gelFutur === null) ? null : $gelFutur - $gelRef,
        'donnees_incompletes' => ($manquantsRef + $manquantsFutur) > 0,
        'seuil' => fictif_seuil($nomCulture),
        'verdict' => null,
    ];
}
