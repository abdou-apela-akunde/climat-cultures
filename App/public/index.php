<?php
// Point d'entrée du site : choisit la vue à afficher selon ?page=
// DEV-B : vues et routes d'affichage. DEV-A : branchement sur la base (pont_vues.php), erreurs, effacement.

$vues = __DIR__ . '/../vues';
require_once $vues . '/outils.php';
require_once __DIR__ . '/../../scripts/lib/pont_vues.php';

require_once __DIR__ . '/../../scripts/lib/securite.php';

envoyer_en_tetes_securite();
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

function indisponible(string $page, ?string $message = null): void
{
    http_response_code(503);
    afficher('etats/indisponible.php', ['titre' => 'Service indisponible', 'page' => $page, 'message' => $message]);
}

$page = parametre($_GET, 'page', 30) ?: 'accueil';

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
            'communeChoisie' => parametre($_GET, 'commune', 5),
            'cultureChoisie' => parametre($_GET, 'culture'),
        ]);
        break;

    case 'resultat':
        $commune = parametre($_GET, 'commune', 5);
        $culture = parametre($_GET, 'culture');
        try {
            if ($demo) {
                $donnees = fictif_resultat($commune, $culture);
                if ($donnees === null) { throw new InvalidArgumentException('inconnu'); }
            } else {
                $pdo = base();
                if ($pdo === null) { indisponible($page); break; }
                demarrer_session();
                $_SESSION['calculs'] ??= [];
                $donnees = pont_resultat($pdo, $commune, $culture, static fn(): bool => calcul_permis($_SESSION['calculs'], time()));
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
            indisponible($page, $e instanceof ApiException ? message_erreur_api($e) : null);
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

    case 'connexion':   // espace administrateur : POST + CSRF + verrouillage après 5 échecs
        if (admin_connecte()) { header('Location: index.php?page=admin', true, 303); break; }
        $erreur = null;
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!csrf_valide(parametre($_POST, 'csrf', 64))) {
                http_response_code(400); $erreur = 'Demande invalide : rechargez la page.';
            } else {
                $_SESSION['admin_etat'] ??= [];
                $r = tenter_connexion($_SESSION['admin_etat'], parametre($_POST, 'identifiant'), parametre($_POST, 'mot_de_passe', 200),
                    (string) getenv('ADMIN_USER'), (string) getenv('ADMIN_PASSWORD_HASH'), time());
                if ($r === 'ok') {
                    session_regenerate_id(true);
                    $_SESSION['admin'] = true;
                    header('Location: index.php?page=admin', true, 303);
                    break;
                }
                http_response_code($r === 'verrouille' ? 429 : 401);
                $erreur = match ($r) {
                    'verrouille' => 'Trop d\'essais : réessayez dans 15 minutes.',
                    'non_configure' => 'L\'espace d\'administration n\'est pas activé.',
                    default => 'Identifiant ou mot de passe incorrect.',
                };
            }
        }
        afficher('admin/connexion.php', ['titre' => 'Administration', 'page' => $page, 'csrf' => jeton_csrf(), 'erreur' => $erreur]);
        break;

    case 'admin':
    case 'admin_purger':
        if (!admin_connecte()) { header('Location: index.php?page=connexion', true, 303); break; }
        $pdo = base();
        if ($pdo === null) { indisponible($page); break; }
        $purge = null;
        if ($page === 'admin_purger') {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_valide(parametre($_POST, 'csrf', 64))) {
                http_response_code(400);
                afficher('etats/invalide.php', ['titre' => 'Demande refusée', 'page' => $page, 'message' => "La demande n'est pas valide."]);
                break;
            }
            $purge = purger_anciennes_lignes($pdo, 30);
        }
        afficher('admin/tableau.php', ['titre' => 'Administration', 'page' => 'admin', 'stats' => stats_admin($pdo), 'csrf' => jeton_csrf(), 'purge' => $purge]);
        break;

    case 'deconnexion':
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_valide(parametre($_POST, 'csrf', 64))) {
            unset($_SESSION['admin']);
            session_regenerate_id(true);
        }
        header('Location: index.php', true, 303);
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
