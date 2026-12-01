<?php
declare(strict_types=1);
/** Droit à l'effacement : supprime toutes les lignes de la session du visiteur, puis oublie son identifiant. */
require __DIR__ . '/../scripts/lib/web.php';
charger_env_auto();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valide($_POST['csrf'] ?? null)) {
    erreur_page(400, 'Demande refusée', 'La demande d’effacement n’est pas valide. Revenez au résultat et réessayez.');
}
try {
    if (getenv('APP_DEMO') !== '1') { effacer_session(connexion_bdd(), demarrer_session()); }
    $_SESSION = [];
    session_destroy();
} catch (Throwable $e) {
    error_log('effacer.php : ' . get_class($e));
    erreur_page(503, 'Service indisponible', 'L’effacement n’a pas pu être fait. Réessayez, ou demandez-le à l’équipe.');
}
header('Location: index.php?efface=1', true, 303);
exit;
