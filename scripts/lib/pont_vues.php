<?php
declare(strict_types=1);
/**
 * Pont DEV-A → vues de DEV-B (App/vues/). Remplace donnees_fictives.php au branchement.
 * Les vues attendent : commune{code_insee,nom,departement}, culture{nom}, periodes{reference,horizon_2050},
 * seuil{valeur,unite,statut,source}, difference_jours_gel, donnees_incompletes, verdict.
 */
require_once __DIR__ . '/session_web.php';
require_once __DIR__ . '/verdict.php';
require_once __DIR__ . '/securite.php';

/** Pure : traduit la forme de forme_resultat() vers celle des vues (seuil de gel uniquement au sprint 1). */
function adapter_resultat(array $r): array
{
    $g = $r['seuils']['jours_gel'];
    return [
        'commune' => $r['commune'],
        'culture' => ['nom' => $r['culture']],
        'periodes' => [
            'reference' => $r['horizons']['reference'],
            'horizon_2050' => $r['horizons']['horizon_2050'],
        ],
        'difference_jours_gel' => $r['difference_jours_gel'],
        'donnees_incompletes' => $r['donnees_incompletes'],
        'seuil' => ['valeur' => $g['valeur'], 'unite' => $g['unite'], 'statut' => $g['statut'], 'source' => $g['source']],
        'verdict' => $r['verdict'],
    ];
}

function pont_communes(PDO $pdo): array
{
    return $pdo->query('SELECT code_insee, nom, departement FROM Dim_Commune ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
}

function pont_cultures(PDO $pdo): array
{
    return $pdo->query('SELECT nom FROM Dim_Culture ORDER BY id_culture')->fetchAll(PDO::FETCH_ASSOC);
}

const INDICATEURS = ['jours_gel', 'gdd', 'jours_stress', 'bilan_hydrique'];

/**
 * Pure : assemble les résultats de plusieurs modèles pour les vues.
 * Compatibilité : `periodes`, `seuil`, `difference_jours_gel`, `donnees_incompletes` gardent la forme du sprint 1
 * (valeurs = moyenne des modèles) ; `verdict` reste une phrase ; le détail est dans `verdict_detail`.
 * @param array<string,array> $resultats nom du modèle → forme_resultat()
 * @param array<string,string> $erreurs nom du modèle → message affichable
 */
function agreger_resultats(array $resultats, array $erreurs = []): array
{
    $noms = array_keys($resultats);
    $premier = $resultats[$noms[0]];
    $moy = static function (array $v): ?float { $v = array_filter($v, static fn($x) => $x !== null); return $v === [] ? null : array_sum($v) / count($v); };

    $periodes = []; $fourch = [];
    foreach (['reference', 'horizon_2050'] as $h) {
        $periodes[$h] = ['libelle' => $premier['horizons'][$h]['libelle'], 'verdict' => null];
        foreach (INDICATEURS as $k) {
            $vals = array_map(static fn($r) => $r['horizons'][$h][$k], $resultats);
            $periodes[$h][$k] = $moy(array_values($vals));
            $fourch[$k][$h] = calculer_fourchette(array_values($vals));
        }
        $periodes[$h]['nb_annees_valides'] = min(array_map(static fn($r) => $r['horizons'][$h]['nb_annees_valides'], $resultats));
        $periodes[$h]['nb_jours_manquants'] = array_sum(array_map(static fn($r) => $r['horizons'][$h]['nb_jours_manquants'], $resultats));
    }
    foreach (INDICATEURS as $k) {
        $diffs = array_map(static fn($r) => ($r['horizons']['reference'][$k] === null || $r['horizons']['horizon_2050'][$k] === null)
            ? null : $r['horizons']['horizon_2050'][$k] - $r['horizons']['reference'][$k], $resultats);
        $fourch[$k]['difference'] = calculer_fourchette(array_values($diffs));
    }

    $modeles = []; $verdicts = []; $signaux = [];
    foreach ($resultats as $nom => $r) {
        $sg = signaux_modele($r['horizons']['reference'], $r['horizons']['horizon_2050'], $r['parametres_culture']);
        $v = verdict_modele($sg);
        $verdicts[$nom] = $v; $signaux[$nom] = $sg;
        $modeles[] = ['nom' => $nom, 'periodes' => ['reference' => $r['horizons']['reference'], 'horizon_2050' => $r['horizons']['horizon_2050']],
                      'verdict' => $v, 'signaux' => $sg];
    }
    $utilises = array_unique(array_column(array_merge(...array_values($signaux)) ?: [], 'indicateur'));
    $verifies = true;
    foreach ($utilises as $ind) { if (isset($premier['seuils'][$ind]) && $premier['seuils'][$ind]['statut'] !== 'vérifié') { $verifies = false; } }
    if ($utilises === [] ) { $verifies = false; }
    $vg = verdict_global($verdicts, $signaux, $verifies);
    $g = $premier['seuils']['jours_gel'];
    return [
        'commune' => $premier['commune'],
        'culture' => ['nom' => $premier['culture']],
        'periodes' => $periodes,
        'difference_jours_gel' => ($periodes['reference']['jours_gel'] === null || $periodes['horizon_2050']['jours_gel'] === null)
            ? null : $periodes['horizon_2050']['jours_gel'] - $periodes['reference']['jours_gel'],
        'donnees_incompletes' => array_sum(array_column($periodes, 'nb_jours_manquants')) > 0,
        'seuil' => ['valeur' => $g['valeur'], 'unite' => $g['unite'], 'statut' => $g['statut'], 'source' => $g['source']],
        'seuils' => $premier['seuils'],
        'nb_modeles' => count($resultats),
        'modeles' => $modeles,
        'fourchette' => $fourch,
        'erreurs_modeles' => $erreurs,
        'verdict' => $vg['code'] === null ? null : 'Verdict ' . mb_strtolower($vg['libelle']) . ($vg['indicatif'] ? ' (indicatif)' : ''),
        'verdict_detail' => $vg,
    ];
}

/**
 * Calcule si besoin (flux A, B, C) pour chaque modèle validé, lit en base, agrège.
 * Un modèle en erreur n'empêche pas d'afficher les autres (message par modèle) ; si tous échouent, l'erreur est relancée.
 * @throws InvalidArgumentException paramètres invalides ou commune/culture inconnue
 * @throws ApiException si aucun modèle n'a pu répondre
 */
function pont_resultat(PDO $pdo, string $code, string $culture, ?callable $autoriserCalcul = null): array
{
    if (preg_match('/^[0-9][0-9AB][0-9]{3}$/', $code) !== 1 || $culture === '' || mb_strlen($culture) > 60) {
        throw new InvalidArgumentException('Paramètres invalides.');
    }
    $idSession = demarrer_session();
    $noms = modeles_valides($pdo);
    if ($noms === []) { throw new RuntimeException('Aucun modèle validé dans Dim_Modele.'); }
    $client = null; $resultats = []; $erreurs = []; $premiere = null;
    foreach ($noms as $nom) {
        try {
            if (!simulation_existe($pdo, $idSession, $code, $culture, $nom)) {
                if ($autoriserCalcul !== null && $client === null && !$autoriserCalcul()) { throw new LimiteVisiteur('Trop de nouveaux calculs pour cette session.'); }
                if ($client === null) {
                    $cle = (string) getenv('OPENMETEO_API_KEY');
                    if ($cle === '') { throw new RuntimeException('OPENMETEO_API_KEY absente'); }
                    $client = new OpenMeteoClient($cle, dossier_cache());
                    set_time_limit(120);
                }
                lancer_simulation($pdo, $client, $idSession, $code, $culture, $nom);
            }
            $r = lire_resultat($pdo, $idSession, $code, $culture, $nom);
            if (count($r['horizons']) < 2) { throw new DonneesVides('Moins de deux horizons en base.'); }
            $resultats[$nom] = $r;
        } catch (ApiException $e) {
            error_log("pont_resultat $nom : " . get_class($e));
            $erreurs[$nom] = message_erreur_api($e); $premiere ??= $e;
        }
    }
    if ($resultats === []) { throw $premiere ?? new DonneesVides('Aucun résultat.'); }
    return agreger_resultats($resultats, $erreurs);
}
