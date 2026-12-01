<?php
declare(strict_types=1);
/** Aides web communes (DEV-A) : .env, session, jeton CSRF, cache. Ne définit PAS e() ni nombre() : ils sont dans App/vues/outils.php (DEV-B). */
require_once __DIR__ . '/db.php';   // charger_env_auto() est dans db.php
require_once __DIR__ . '/simulation.php';
require_once __DIR__ . '/resultat.php';


/** Démarre la session PHP et renvoie l'identifiant de session de calcul (32 hexadécimaux). */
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

/** Dossier de cache des séries : hors du dossier public, jamais dans git. */
function dossier_cache(): string { return sys_get_temp_dir() . '/cache_openmeteo'; }
