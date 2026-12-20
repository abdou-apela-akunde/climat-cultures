<?php
// Petites fonctions d'affichage communes à toutes les vues.

// Echappe un texte avant de l'écrire dans la page
function e($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Affiche un nombre arrondi, ou « non disponible » si la valeur est vide.
// Un null ne doit jamais devenir 0.
function nombre($valeur, int $decimales = 0): string
{
    if ($valeur === null || $valeur === '') {
        return 'non disponible';
    }
    return number_format((float) $valeur, $decimales, ',', ' ');
}

// Libellé lisible du statut d'un seuil.
// On accepte le libellé direct ou le code de la base.
function libelle_statut(?string $statut): string
{
    $libelles = [
        'a_verifier' => 'à vérifier',
        'à vérifier' => 'à vérifier',
        'verifie' => 'vérifié',
        'verifiee' => 'vérifié',
        'vérifié' => 'vérifié',
        'non_source' => 'non sourcé',
        'non_renseignee' => 'non sourcé',
        'non sourcé' => 'non sourcé',
    ];
    if ($statut === null || $statut === '') {
        return 'non sourcé';
    }
    return $libelles[$statut] ?? $statut;
}

// Classe CSS de l'étiquette du statut
function classe_statut(?string $statut): string
{
    $libelle = libelle_statut($statut);
    if ($libelle === 'vérifié') {
        return 'etiquette etiquette-ok';
    }
    if ($libelle === 'à vérifier') {
        return 'etiquette etiquette-attention';
    }
    return 'etiquette etiquette-neutre';
}

// Phrase de synthèse à partir de la différence (horizon 2050 moins référence)
function phrase_synthese($difference): string
{
    if ($difference === null || $difference === '') {
        return "Évolution des jours de gel non disponible";
    }
    $ecart = (int) round(abs((float) $difference));
    if ($ecart === 0) {
        return "Environ autant de jours de gel par an d'ici 2050";
    }
    $jours = $ecart === 1 ? 'jour' : 'jours';
    if ($difference < 0) {
        return "Environ $ecart $jours de gel en moins par an d'ici 2050";
    }
    return "Environ $ecart $jours de gel en plus par an d'ici 2050";
}

// Vrai tant que les données fictives sont branchées
function fictif(): bool
{
    return defined('DONNEES_FICTIVES') && DONNEES_FICTIVES;
}

// Fourchette des modèles : « 8 à 11 », une seule valeur si min = max,
// ou « non disponible » si la fourchette est vide
function fourchette($f, int $decimales = 0): string
{
    if (!is_array($f) || ($f['min'] ?? null) === null || ($f['max'] ?? null) === null) {
        return 'non disponible';
    }
    $min = nombre($f['min'], $decimales);
    $max = nombre($f['max'], $decimales);
    return $min === $max ? $min : "$min à $max";
}

// Texte « selon 2 modèles » à partir du nombre de modèles
function selon_modeles($n): string
{
    $n = (int) $n;
    if ($n <= 0) {
        return 'aucun modèle';
    }
    return $n === 1 ? 'selon 1 seul modèle' : "selon $n modèles";
}

// Libellé lisible d'un code de verdict
function libelle_verdict(?string $code): string
{
    $libelles = [
        'favorable' => 'Favorable',
        'a_surveiller' => 'À surveiller',
        'defavorable' => 'Défavorable',
    ];
    if ($code === null || $code === '') {
        return 'non disponible';
    }
    return $libelles[$code] ?? $code;
}

// Les quatre indicateurs, avec leur nom et leur unité
function liste_indicateurs(): array
{
    return [
        'jours_gel' => ['nom' => 'Jours de gel', 'unite' => 'jours par an'],
        'gdd' => ['nom' => 'Degrés-jours de croissance', 'unite' => '°C·jours par an'],
        'jours_stress' => ['nom' => 'Jours de forte chaleur', 'unite' => 'jours par an'],
        'bilan_hydrique' => ['nom' => 'Bilan hydrique', 'unite' => 'mm par an'],
    ];
}

// Ecart horizon 2050 moins référence, avec son signe, ou « non disponible »
function ecart($reference, $futur): string
{
    if ($reference === null || $futur === null || $reference === '' || $futur === '') {
        return 'non disponible';
    }
    $d = round((float) $futur - (float) $reference);
    return ($d > 0 ? '+' : '') . nombre($d);
}
