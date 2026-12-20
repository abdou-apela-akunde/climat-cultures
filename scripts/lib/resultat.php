<?php
declare(strict_types=1);
/**
 * Lecture et mise en forme du résultat d'une simulation (DEV-A).
 * Forme fournie aux vues (DEV-B) : voir forme_resultat().
 */

/** Libellés affichés pour le statut d'un seuil. Un seuil absent de Ref_Source_Seuil est « non sourcé ». */
const STATUTS_SEUIL = ['a_verifier' => 'à vérifier', 'verifie' => 'vérifié', 'valeur_absente' => 'valeur absente', 'non_applicable' => 'non applicable'];

/** Indicateur → paramètre de seuil de Dim_Culture dont il dépend. */
const SEUIL_DE = ['jours_gel' => 'seuil_gel_c', 'gdd' => 't_base_c', 'jours_stress' => 'seuil_stress_thermique_c'];

/** Pure (testable sans base) : assemble ce que les vues affichent. */
function forme_resultat(array $commune, array $culture, string $modele, array $lignes, array $sources): array
{
    $horizons = [];
    foreach ($lignes as $l) {
        $horizons[$l['horizon']] = [
            'libelle' => $l['libelle'],
            'jours_gel' => $l['jours_gel'] === null ? null : (float) $l['jours_gel'],
            'gdd' => $l['gdd'] === null ? null : (float) $l['gdd'],
            'jours_stress' => $l['jours_stress'] === null ? null : (float) $l['jours_stress'],
            'bilan_hydrique' => $l['bilan_hydrique'] === null ? null : (float) $l['bilan_hydrique'],
            'nb_annees_valides' => (int) $l['nb_annees_valides'],
            'nb_jours_manquants' => (int) $l['nb_jours_manquants'],
            'verdict' => $l['verdict'],
        ];
    }
    $ref = $horizons['reference']['jours_gel'] ?? null;
    $fut = $horizons['horizon_2050']['jours_gel'] ?? null;
    $incomplet = false;
    foreach ($horizons as $h) { $incomplet = $incomplet || $h['nb_jours_manquants'] > 0; }

    // Seuils : valeur de Dim_Culture, statut et source de Ref_Source_Seuil. Sans ligne de sourçage : « non sourcé ».
    $seuils = [];
    foreach (SEUIL_DE as $indicateur => $param) {
        $s = $sources[$param] ?? null;
        $seuils[$indicateur] = [
            'parametre' => $param,
            'valeur' => $culture[$param] === null ? null : (float) $culture[$param],
            'unite' => $s['unite'] ?? '°C',
            'statut' => $s === null ? 'non sourcé' : (STATUTS_SEUIL[$s['statut']] ?? $s['statut']),
            'source' => $s['source_primaire'] ?? null,
            'url' => $s['url'] ?? null,
            'date_consultation' => $s['date_consultation'] ?? null,
        ];
    }
    return [
        'commune' => ['nom' => $commune['nom'], 'departement' => $commune['departement'], 'code_insee' => $commune['code_insee']],
        'culture' => $culture['nom'],
        'modele' => $modele,
        'horizons' => $horizons,
        'difference_jours_gel' => ($ref === null || $fut === null) ? null : $fut - $ref,
        'donnees_incompletes' => $incomplet,
        'seuils' => $seuils,
        'parametres_culture' => [
            'gdd_maturite_cj' => ($culture['gdd_maturite_cj'] ?? null) === null ? null : (float) $culture['gdd_maturite_cj'],
            'periode_debut_mmjj' => $culture['periode_debut_mmjj'] ?? null,
            'periode_fin_mmjj' => $culture['periode_fin_mmjj'] ?? null,
        ],
        'verdict' => null,   // règle d'attribution non définie (DATA 2) : jamais affiché tant qu'elle n'existe pas
    ];
}

function simulation_existe(PDO $pdo, string $idSession, string $codeInsee, string $nomCulture, string $nomModele): bool
{
    $q = $pdo->prepare('SELECT COUNT(*) FROM Fact_Indicateur f
        JOIN Dim_Commune c USING (id_commune) JOIN Dim_Culture u USING (id_culture) JOIN Dim_Modele m USING (id_modele)
        WHERE f.id_session = ? AND c.code_insee = ? AND u.nom = ? AND m.nom_modele = ?');
    $q->execute([$idSession, $codeInsee, $nomCulture, $nomModele]);
    return (int) $q->fetchColumn() >= 2;
}

/** Premier modèle au statut « valide » (aujourd'hui MRI_AGCM3_2_S). */
function modele_par_defaut(PDO $pdo): string
{
    $m = $pdo->query("SELECT nom_modele FROM Dim_Modele WHERE statut_test = 'valide' ORDER BY id_modele LIMIT 1")->fetchColumn();
    if ($m === false) { throw new RuntimeException('Aucun modèle validé dans Dim_Modele.'); }
    return (string) $m;
}

/** Noms des modèles au statut « valide » (au plus 3), dans l'ordre de la dimension. */
function modeles_valides(PDO $pdo): array
{
    return array_map('strval', $pdo->query("SELECT nom_modele FROM Dim_Modele WHERE statut_test = 'valide' ORDER BY id_modele LIMIT 3")->fetchAll(PDO::FETCH_COLUMN));
}

/** Lit en base (requête préparée, filtrée par session) puis met en forme. */
function lire_resultat(PDO $pdo, string $idSession, string $codeInsee, string $nomCulture, string $nomModele): array
{
    $un = static function (string $sql, array $p) use ($pdo): ?array {
        $q = $pdo->prepare($sql); $q->execute($p); $r = $q->fetch(PDO::FETCH_ASSOC); return $r ?: null;
    };
    $commune = $un('SELECT * FROM Dim_Commune WHERE code_insee = ?', [$codeInsee]);
    $culture = $un('SELECT * FROM Dim_Culture WHERE nom = ?', [$nomCulture]);
    if ($commune === null || $culture === null) { throw new InvalidArgumentException('Commune ou culture inconnue.'); }
    $q = $pdo->prepare('SELECT t.horizon, t.libelle, f.jours_gel, f.gdd, f.jours_stress, f.bilan_hydrique,
            f.nb_annees_valides, f.nb_jours_manquants, f.verdict
        FROM Fact_Indicateur f JOIN Dim_Temps t USING (id_temps) JOIN Dim_Modele m USING (id_modele)
        WHERE f.id_session = ? AND f.id_commune = ? AND f.id_culture = ? AND m.nom_modele = ?
        ORDER BY t.annee_debut');
    $q->execute([$idSession, $commune['id_commune'], $culture['id_culture'], $nomModele]);
    $lignes = $q->fetchAll(PDO::FETCH_ASSOC);
    $s = $pdo->prepare('SELECT parametre, unite, source_primaire, url, date_consultation, statut FROM Ref_Source_Seuil WHERE id_culture = ?');
    $s->execute([$culture['id_culture']]);
    $sources = [];
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) { $sources[$r['parametre']] ??= $r; }
    return forme_resultat($commune, $culture, $nomModele, $lignes, $sources);
}
