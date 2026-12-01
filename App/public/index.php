<?php
// Point d'entrée du site : choisit la vue à afficher selon ?page=

$vues = __DIR__ . '/../vues';
require_once $vues . '/outils.php';
require_once $vues . '/donnees_fictives.php';

// Affiche une vue entre l'en-tête et le pied de page
function afficher(string $fichier, array $variables = []): void
{
    global $vues;
    extract($variables);
    include $vues . '/partiels/entete.php';
    include $vues . '/' . $fichier;
    include $vues . '/partiels/pied.php';
}

$page = $_GET['page'] ?? 'accueil';

switch ($page) {
    case 'accueil':
        afficher('accueil.php', ['titre' => 'Accueil', 'page' => $page]);
        break;

    case 'selection':
        afficher('selection.php', [
            'titre' => 'Explorer votre commune',
            'page' => $page,
            'communes' => fictif_communes(),
            'cultures' => fictif_cultures(),
            'communeChoisie' => $_GET['commune'] ?? '',
            'cultureChoisie' => $_GET['culture'] ?? '',
        ]);
        break;

    case 'resultat':
        $commune = trim($_GET['commune'] ?? '');
        $culture = trim($_GET['culture'] ?? '');
        // Intégration : remplacer fictif_resultat() par la fonction de DEV-A
        $donnees = fictif_resultat($commune, $culture);
        if ($donnees === null) {
            http_response_code(400);
            afficher('etats/invalide.php', ['titre' => 'Paramètres invalides', 'page' => $page, 'message' => null]);
        } else {
            afficher('resultat.php', ['titre' => 'Résultat', 'page' => $page, 'donnees' => $donnees]);
        }
        break;

    case 'methode':
        afficher('methode.php', ['titre' => 'Méthode & sources', 'page' => $page]);
        break;

    case 'chargement':
        afficher('etats/chargement.php', ['titre' => 'Chargement', 'page' => $page, 'message' => null]);
        break;

    case 'aucune-donnee':
        afficher('etats/aucune-donnee.php', ['titre' => 'Aucune donnée', 'page' => $page, 'message' => null]);
        break;

    case 'indisponible':
        http_response_code(503);
        afficher('etats/indisponible.php', ['titre' => 'Service indisponible', 'page' => $page, 'message' => null]);
        break;

    case 'invalide':
        http_response_code(400);
        afficher('etats/invalide.php', ['titre' => 'Paramètres invalides', 'page' => $page, 'message' => null]);
        break;

    default:
        http_response_code(404);
        afficher('etats/invalide.php', ['titre' => 'Page introuvable', 'page' => $page, 'message' => "Cette page n'existe pas."]);
}
