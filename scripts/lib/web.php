<?php
declare(strict_types=1);
/** Outils communs aux pages web (DEV-A). Les pages elles-mêmes sont dans public/, les vues HTML dans public/vues/ (DEV-B). */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/simulation.php';
require_once __DIR__ . '/resultat.php';

const VUES = __DIR__ . '/../../public/vues';

/** Charge .env : à la racine du dépôt, sinon deux niveaux au-dessus (~/.env quand le dépôt est dans ~/www/). */
function charger_env_auto(): void
{
    $racine = dirname(__DIR__, 2);
    foreach ([$racine . '/.env', dirname($racine, 2) . '/.env'] as $f) {
        if (is_file($f)) { charger_env($f); return; }
    }
}

/** Échappement HTML de toute valeur affichée. */
function e(string|int|float|null $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Nombre au format français : 11,4 ; null → « non disponible », jamais 0. */
function nombre(?float $v, int $dec = 1): string { return $v === null ? 'non disponible' : number_format($v, $dec, ',', ' '); }

/** Démarre la session PHP (cookie sans JavaScript, SameSite) et renvoie l'identifiant de session de calcul (32 hexadécimaux). */
function demarrer_session(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('cc_session');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS'])]);
        session_start();
    }
    if (!isset($_SESSION['id_session']) || !session_valide((string) $_SESSION['id_session'])) { $_SESSION['id_session'] = nouvelle_session(); }
    return $_SESSION['id_session'];
}

function jeton_csrf(): string { demarrer_session(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_valide(?string $j): bool { demarrer_session(); return is_string($j) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $j); }

/** Affiche une vue de public/vues/ avec ses données, puis termine. */
function rendre(string $vue, array $donnees = [], int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    extract($donnees, EXTR_SKIP);
    require VUES . '/' . $vue . '.php';
    exit;
}

/** Page d'erreur uniforme (écrans « Service indisponible », « Aucune donnée », « Paramètres invalides »). */
function erreur_page(int $code, string $titre, string $message): never
{
    rendre('erreur', ['titre' => $titre, 'message' => $message], $code);
}

/** Dossier de cache des séries : hors du dossier public, jamais dans git. */
function dossier_cache(): string { return sys_get_temp_dir() . '/cache_openmeteo'; }
