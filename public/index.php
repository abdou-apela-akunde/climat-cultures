<?php
declare(strict_types=1);
/** Accueil + sélection commune × culture (contrôleur DEV-A ; la vue est public/vues/accueil.php, DEV-B). */
require __DIR__ . '/../scripts/lib/web.php';
charger_env_auto();

$demo = getenv('APP_DEMO') === '1';
try {
    if ($demo) {
        require_once __DIR__ . '/../scripts/lib/donnees_fictives.php';
        $communes = communes_fictives();
        $cultures = cultures_fictives();
    } else {
        $pdo = connexion_bdd();
        $communes = $pdo->query('SELECT code_insee, nom, departement FROM Dim_Commune ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
        $cultures = $pdo->query('SELECT nom FROM Dim_Culture ORDER BY nom')->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Throwable $e) {
    error_log('index.php : ' . get_class($e));   // jamais le message : il peut contenir l'hôte de la base
    erreur_page(503, 'Service indisponible', 'La base de données ne répond pas. Réessayez dans quelques minutes.');
}
rendre('accueil', ['communes' => $communes, 'cultures' => $cultures, 'demo' => $demo, 'efface' => isset($_GET['efface'])]);
