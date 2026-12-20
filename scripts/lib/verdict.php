<?php
declare(strict_types=1);
/**
 * Comparaison de plusieurs modèles climatiques et verdict justifié (DEV-A). Fonctions pures, testables sans base.
 *
 * ATTENTION : les règles ci-dessous sont des RÈGLES DE TRAVAIL du sprint 2. Les seuils de tolérance
 * (constantes TOLERANCES) n'ont pas encore été validés par DATA 2 ; le verdict est donc toujours présenté
 * comme « indicatif » tant que les seuils agronomiques eux-mêmes ne sont pas au statut « vérifié ».
 * Un indicateur sans les données nécessaires n'est PAS évalué : il n'entre pas dans le verdict (jamais traité comme 0).
 */

/** Tolérances (en jours par an, ou en proportion) — à valider par DATA 2. */
const TOLERANCES = [
    'gel_vigilance_j'   => 0.0,   // hausse des jours de gel au-dessus de ce seuil : à surveiller
    'gel_risque_j'      => 2.0,   // hausse supérieure : défavorable
    'stress_vigilance_j' => 1.0,  // hausse des jours de stress thermique
    'stress_risque_j'   => 5.0,
    'bilan_vigilance'   => 0.10,  // baisse relative du bilan hydrique
    'bilan_risque'      => 0.25,
    'bilan_absolu_vigilance_mm' => 20.0,   // utilisé quand le bilan de référence est proche de 0
    'bilan_absolu_risque_mm'    => 50.0,
    'gdd_vigilance'     => 0.90,  // part du cumul de degrés-jours de maturité atteinte
];

const NIVEAUX = ['ok' => 'pas de changement défavorable', 'vigilance' => 'à surveiller', 'risque' => 'défavorable'];
const LIBELLES_VERDICT = ['favorable' => 'Favorable', 'a_surveiller' => 'À surveiller', 'defavorable' => 'Défavorable'];

/** Nombre au format français : 11,3 (jamais d'espace insécable, pour rester simple à tester). */
function fr(float $x, int $d = 1): string { return str_replace('.', ',', number_format($x, $d, '.', '')); }

/** Fourchette (min, max) d'une liste de valeurs ; les valeurs NULL sont ignorées ; NULL si aucune valeur. */
function calculer_fourchette(array $valeurs): ?array
{
    $v = array_values(array_filter($valeurs, static fn($x) => $x !== null));
    return $v === [] ? null : ['min' => min($v), 'max' => max($v), 'n' => count($v)];
}

/**
 * Signaux d'un modèle : un par indicateur évaluable.
 * @param array $ref  indicateurs de la période de référence (jours_gel, gdd, jours_stress, bilan_hydrique)
 * @param array $fut  indicateurs de l'horizon 2050
 * @param array $culture paramètres de la culture (gdd_maturite_cj, periode_debut_mmjj, periode_fin_mmjj)
 * @return array<int,array{indicateur:string,niveau:string,texte:string}>
 */
function signaux_modele(array $ref, array $fut, array $culture): array
{
    $s = [];
    // Gel
    if (($ref['jours_gel'] ?? null) !== null && ($fut['jours_gel'] ?? null) !== null) {
        $d = $fut['jours_gel'] - $ref['jours_gel'];
        $n = $d > TOLERANCES['gel_risque_j'] ? 'risque' : ($d > TOLERANCES['gel_vigilance_j'] ? 'vigilance' : 'ok');
        $s[] = ['indicateur' => 'jours_gel', 'niveau' => $n,
            'texte' => 'Jours de gel : ' . fr($ref['jours_gel']) . ' → ' . fr($fut['jours_gel']) . ' par an (' . ($d >= 0 ? '+' : '−') . fr(abs($d)) . ')'];
    }
    // Stress thermique
    if (($ref['jours_stress'] ?? null) !== null && ($fut['jours_stress'] ?? null) !== null) {
        $d = $fut['jours_stress'] - $ref['jours_stress'];
        $n = $d > TOLERANCES['stress_risque_j'] ? 'risque' : ($d > TOLERANCES['stress_vigilance_j'] ? 'vigilance' : 'ok');
        $s[] = ['indicateur' => 'jours_stress', 'niveau' => $n,
            'texte' => 'Jours de stress thermique : ' . fr($ref['jours_stress']) . ' → ' . fr($fut['jours_stress']) . ' par an (' . ($d >= 0 ? '+' : '−') . fr(abs($d)) . ')'];
    }
    // Bilan hydrique : baisse relative (ou absolue si la référence est proche de 0)
    if (($ref['bilan_hydrique'] ?? null) !== null && ($fut['bilan_hydrique'] ?? null) !== null) {
        $baisse = $ref['bilan_hydrique'] - $fut['bilan_hydrique'];
        if (abs($ref['bilan_hydrique']) >= 50.0) {
            $part = $baisse / abs($ref['bilan_hydrique']);
            $n = $part > TOLERANCES['bilan_risque'] ? 'risque' : ($part > TOLERANCES['bilan_vigilance'] ? 'vigilance' : 'ok');
        } else {
            $n = $baisse > TOLERANCES['bilan_absolu_risque_mm'] ? 'risque' : ($baisse > TOLERANCES['bilan_absolu_vigilance_mm'] ? 'vigilance' : 'ok');
        }
        $s[] = ['indicateur' => 'bilan_hydrique', 'niveau' => $n,
            'texte' => 'Bilan hydrique : ' . fr($ref['bilan_hydrique'], 0) . ' → ' . fr($fut['bilan_hydrique'], 0) . ' mm par an'];
    }
    // Degrés-jours : évalué seulement si la culture a une période de végétation ET un besoin de maturité
    $periodeConnue = ($culture['periode_debut_mmjj'] ?? null) !== null && ($culture['periode_fin_mmjj'] ?? null) !== null;
    if ($periodeConnue && ($culture['gdd_maturite_cj'] ?? null) !== null && ($fut['gdd'] ?? null) !== null && $culture['gdd_maturite_cj'] > 0) {
        $part = $fut['gdd'] / $culture['gdd_maturite_cj'];
        $n = $part >= 1.0 ? 'ok' : ($part >= TOLERANCES['gdd_vigilance'] ? 'vigilance' : 'risque');
        $s[] = ['indicateur' => 'gdd', 'niveau' => $n,
            'texte' => 'Degrés-jours à 2050 : ' . fr($fut['gdd'], 0) . ' pour ' . fr((float) $culture['gdd_maturite_cj'], 0) . ' nécessaires à la maturité'];
    }
    return $s;
}

/** Verdict d'un modèle : le pire niveau parmi les signaux évalués ; NULL si rien n'est évaluable. */
function verdict_modele(array $signaux): ?string
{
    if ($signaux === []) { return null; }
    $niveaux = array_column($signaux, 'niveau');
    if (in_array('risque', $niveaux, true)) { return 'defavorable'; }
    if (in_array('vigilance', $niveaux, true)) { return 'a_surveiller'; }
    return 'favorable';
}

/**
 * Verdict global à partir des verdicts de chaque modèle.
 * - verdict affiché = le plus prudent des modèles (défavorable > à surveiller > favorable), règle de DATA 3 (contrat 1.2.0, flux D) ;
 * - modèles en désaccord : on le dit, avec le verdict de chaque modèle dans le détail ; un modèle sans verdict : pas de verdict global ;
 * - un seul modèle disponible : on le dit (pas de fourchette) ;
 * - toujours « indicatif » tant qu'un seuil utilisé n'est pas vérifié.
 * @param array<string,?string> $verdicts nom du modèle → verdict
 * @param array<string,array> $signaux nom du modèle → signaux
 * @param bool $seuilsVerifies tous les seuils utilisés sont au statut « vérifié »
 * @return array{code:?string,libelle:string,accord_modeles:?bool,indicatif:bool,justification:array<int,string>}
 */
function verdict_global(array $verdicts, array $signaux, bool $seuilsVerifies): array
{
    $evalues = array_filter($verdicts, static fn($v) => $v !== null);
    $just = [];
    if ($evalues === []) {
        return ['code' => null, 'libelle' => 'Non évaluable', 'accord_modeles' => null, 'indicatif' => true,
            'justification' => ["Aucun indicateur n'a pu être évalué pour cette culture."]];
    }
    $distincts = array_values(array_unique($evalues));
    $accord = count($distincts) === 1 && count($evalues) === count($verdicts);
    // Le plus prudent des modèles ; un modèle sans verdict : on n'annonce pas « favorable » sur un avis incomplet
    $ordre = ['favorable' => 0, 'a_surveiller' => 1, 'defavorable' => 2];
    $code = count($evalues) < count($verdicts)
        ? null
        : array_search(max(array_map(static fn($v) => $ordre[$v], $evalues)), $ordre, true);
    if ($code === null) {
        return ['code' => null, 'libelle' => 'Non évaluable', 'accord_modeles' => false, 'indicatif' => true,
            'justification' => ["Un des modèles n'a pas pu être évalué (données insuffisantes) : aucun verdict n'est annoncé."]];
    }
    foreach ($signaux as $nom => $liste) {
        foreach ($liste as $sg) { $just[] = ($nom !== '' && count($signaux) > 1 ? "[$nom] " : '') . $sg['texte'] . ' : ' . NIVEAUX[$sg['niveau']]; }
    }
    if (count($evalues) === 1 && count($verdicts) === 1) {
        $just[] = "Un seul modèle climatique disponible : aucune fourchette ne peut être donnée.";
    } elseif ($accord) {
        $just[] = 'Les ' . count($evalues) . ' modèles climatiques concluent de la même façon.';
    } else {
        $just[] = 'Les modèles climatiques ne concluent pas de la même façon : on affiche le verdict le plus prudent (' . LIBELLES_VERDICT[$code] . ').';
    }
    $just[] = $seuilsVerifies
        ? 'Les seuils agronomiques utilisés sont vérifiés.'
        : "Certains seuils agronomiques ne sont pas encore vérifiés : le verdict est indicatif.";
    return ['code' => $code, 'libelle' => LIBELLES_VERDICT[$code], 'accord_modeles' => $accord,
        'indicatif' => !$seuilsVerifies, 'justification' => $just];
}

/** Message affiché au visiteur pour une erreur de l'API : jamais l'exception brute (elle peut contenir une URL). */
function message_erreur_api(Throwable $e): string
{
    return match (true) {
        get_class($e) === 'LimiteVisiteur' => "Vous avez demandé beaucoup de calculs en peu de temps. Réessayez dans une heure.",
        $e instanceof QuotaDepasse => "Le service de projections a atteint sa limite d'appels pour aujourd'hui. Réessayez plus tard.",
        $e instanceof ApiIndisponible => "Le service de projections ne répond pas pour le moment.",
        $e instanceof DonneesVides => "Ce modèle n'a pas de données pour cette commune.",
        $e instanceof ReponseInvalide => "Le service de projections a renvoyé une réponse inattendue.",
        default => "Ce modèle est momentanément indisponible.",
    };
}
