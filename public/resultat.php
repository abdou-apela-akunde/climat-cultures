<?php
declare(strict_types=1);
/**
 * Résultat d'une simulation (contrôleur DEV-A ; vues : public/vues/resultat.php et erreur.php, DEV-B).
 * GET ?commune=51454&culture=Maïs grain
 */
require __DIR__ . '/../scripts/lib/web.php';
charger_env_auto();

$code = (string) ($_GET['commune'] ?? '');
$culture = (string) ($_GET['culture'] ?? '');
if (preg_match('/^[0-9][0-9AB][0-9]{3}$/', $code) !== 1 || $culture === '' || mb_strlen($culture) > 60) {
    erreur_page(400, 'Paramètres invalides', 'La commune ou la culture demandée n’existe pas. Revenez à la sélection.');
}

$demo = getenv('APP_DEMO') === '1';
if ($demo) {
    require_once __DIR__ . '/../scripts/lib/donnees_fictives.php';
    rendre('resultat', ['r' => resultat_fictif($code, $culture), 'demo' => true, 'csrf' => jeton_csrf()]);
}

try {
    $pdo = connexion_bdd();
    $idSession = demarrer_session();
    $modele = modele_par_defaut($pdo);
    if (!simulation_existe($pdo, $idSession, $code, $culture, $modele)) {
        $cle = (string) getenv('OPENMETEO_API_KEY');
        if ($cle === '') { throw new RuntimeException('OPENMETEO_API_KEY absente'); }
        set_time_limit(90);   // deux appels de 30 ans : quelques secondes la première fois, puis le cache
        lancer_simulation($pdo, new OpenMeteoClient($cle, dossier_cache()), $idSession, $code, $culture, $modele);
    }
    $r = lire_resultat($pdo, $idSession, $code, $culture, $modele);
    if (count($r['horizons']) < 2) { throw new DonneesVides('Moins de deux horizons en base.'); }
    rendre('resultat', ['r' => $r, 'demo' => false, 'csrf' => jeton_csrf()]);
} catch (InvalidArgumentException $e) {
    erreur_page(400, 'Paramètres invalides', 'La commune ou la culture demandée n’existe pas. Revenez à la sélection.');
} catch (DonneesVides $e) {
    erreur_page(404, 'Aucune donnée', 'Le modèle climatique ne fournit pas de données pour cette commune. Modifiez votre recherche.');
} catch (QuotaDepasse $e) {
    erreur_page(503, 'Service momentanément saturé', 'Le service de données climatiques a atteint sa limite d’utilisation. Réessayez plus tard.');
} catch (Throwable $e) {
    error_log('resultat.php : ' . get_class($e));   // pas de message : il peut contenir l'URL de l'API, donc la clé
    erreur_page(503, 'Service indisponible', 'Le calcul n’a pas pu aboutir. Réessayez dans quelques minutes.');
}
