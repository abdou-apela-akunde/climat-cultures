<?php
declare(strict_types=1);
/**
 * Pont DEV-A → vues de DEV-B (App/vues/). Remplace donnees_fictives.php au branchement.
 * Les vues attendent : commune{code_insee,nom,departement}, culture{nom}, periodes{reference,horizon_2050},
 * seuil{valeur,unite,statut,source}, difference_jours_gel, donnees_incompletes, verdict.
 */
require_once __DIR__ . '/session_web.php';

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

/**
 * Calcule si besoin (flux A, B, C), lit en base, adapte. Lève InvalidArgumentException, DonneesVides, QuotaDepasse...
 * La clé API vient de l'environnement, jamais d'un paramètre de page.
 */
function pont_resultat(PDO $pdo, string $code, string $culture): array
{
    if (preg_match('/^[0-9][0-9AB][0-9]{3}$/', $code) !== 1 || $culture === '' || mb_strlen($culture) > 60) {
        throw new InvalidArgumentException('Paramètres invalides.');
    }
    $idSession = demarrer_session();
    $modele = modele_par_defaut($pdo);
    if (!simulation_existe($pdo, $idSession, $code, $culture, $modele)) {
        $cle = (string) getenv('OPENMETEO_API_KEY');
        if ($cle === '') { throw new RuntimeException('OPENMETEO_API_KEY absente'); }
        set_time_limit(90);
        lancer_simulation($pdo, new OpenMeteoClient($cle, dossier_cache()), $idSession, $code, $culture, $modele);
    }
    $r = lire_resultat($pdo, $idSession, $code, $culture, $modele);
    if (count($r['horizons']) < 2) { throw new DonneesVides('Moins de deux horizons en base.'); }
    return adapter_resultat($r);
}
