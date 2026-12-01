<?php
// Point d'entrée du site : choisit la vue à afficher selon ?page=
// DEV-B : vues et routes d'affichage. DEV-A : branchement sur la base (pont_vues.php), erreurs, effacement.

$vues = __DIR__ . '/../vues';
require_once $vues . '/outils.php';
require_once __DIR__ . '/../../scripts/lib/pont_vues.php';

charger_env_auto();
$demo = getenv('APP_DEMO') === '1';   // démonstration sans base : données fictives de DEV-B
if ($demo) {
    require_once $vues . '/donnees_fictives.php';
}

// Affiche une vue entre l'en-tête et le pied de page
function afficher(string $fichier, array $variables = []): void
{
    global $vues;
    extract($variables);
    include $vues . '/partiels/entete.php';
    include $vues . '/' . $fichier;
    include $vues . '/partiels/pied.php';
}

// Connexion à la base ; null si elle est injoignable (écran « Service indisponible »)
function base(): ?PDO
{
    try {
        return connexion_bdd();
    } catch (Throwable $e) {
        error_log('index.php : connexion impossible (' . get_class($e) . ')');
        return null;
    }
}

function indisponible(string $page): void
{
    http_response_code(503);
    afficher('etats/indisponible.php', ['titre' => 'Service indisponible', 'page' => $page, 'message' => null]);
}

$page = $_GET['page'] ?? 'accueil';

switch ($page) {
    case 'accueil':
        afficher('accueil.php', ['titre' => 'Accueil', 'page' => $page]);
        break;

    case 'selection':
        if ($demo) {
            $communes = fictif_communes();
            $cultures = fictif_cultures();
        } else {
            $pdo = base();
            if ($pdo === null) { indisponible($page); break; }
            $communes = pont_communes($pdo);
            $cultures = pont_cultures($pdo);
        }
        afficher('selection.php', [
            'titre' => 'Explorer votre commune',
            'page' => $page,
            'communes' => $communes,
            'cultures' => $cultures,
            'communeChoisie' => $_GET['commune'] ?? '',
            'cultureChoisie' => $_GET['culture'] ?? '',
        ]);
        break;

    case 'resultat':
        $commune = trim($_GET['commune'] ?? '');
        $culture = trim($_GET['culture'] ?? '');
        try {
            if ($demo) {
                $donnees = fictif_resultat($commune, $culture);
                if ($donnees === null) { throw new InvalidArgumentException('inconnu'); }
            } else {
                $pdo = base();
                if ($pdo === null) { indisponible($page); break; }
                $donnees = pont_resultat($pdo, $commune, $culture);
            }
            afficher('resultat.php', ['titre' => 'Résultat', 'page' => $page, 'donnees' => $donnees, 'csrf' => jeton_csrf()]);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            afficher('etats/invalide.php', ['titre' => 'Paramètres invalides', 'page' => $page, 'message' => null]);
        } catch (DonneesVides $e) {
            http_response_code(404);
            afficher('etats/aucune-donnee.php', ['titre' => 'Aucune donnée', 'page' => $page, 'message' => null]);
        } catch (Throwable $e) {
            // QuotaDepasse, API, base... : jamais le message (il peut contenir l'URL de l'API, donc la clé)
            error_log('index.php resultat : ' . get_class($e));
            indisponible($page);
        }
        break;

    case 'effacer':   // droit à l'effacement : POST + jeton CSRF uniquement
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_valide($_POST['csrf'] ?? null)) {
            http_response_code(400);
            afficher('etats/invalide.php', ['titre' => 'Demande refusée', 'page' => $page, 'message' => "La demande d'effacement n'est pas valide."]);
            break;
        }
        try {
            if (!$demo) { effacer_session(connexion_bdd(), demarrer_session()); }
            $_SESSION = [];
            session_destroy();
        } catch (Throwable $e) {
            error_log('index.php effacer : ' . get_class($e));
            indisponible($page);
            break;
        }
        header('Location: index.php?efface=1', true, 303);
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
