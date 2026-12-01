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
