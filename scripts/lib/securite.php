<?php
declare(strict_types=1);
require_once __DIR__ . '/OpenMeteoClient.php';
/**
 * Sécurité applicative (DEV-A) : en-têtes, lecture des paramètres, limite d'appels, connexion administrateur.
 * Les fonctions « pures » prennent leur état en paramètre pour être testées sans navigateur ni base.
 */

/** Trop de nouveaux calculs demandés par un même visiteur (protège le quota de la promotion). */
class LimiteVisiteur extends ApiException {}

/** En-têtes de sécurité. Pas de script externe : toute bibliothèque JavaScript doit être hébergée dans App/public/js. */
function en_tetes_securite(): array
{
    return [
        'Content-Security-Policy' => "default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; "
            . "font-src 'self'; connect-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'same-origin',
        'Permissions-Policy' => 'geolocation=(), camera=(), microphone=()',
        'Cache-Control' => 'no-store',
    ];
}

function envoyer_en_tetes_securite(): void
{
    if (headers_sent()) { return; }
    foreach (en_tetes_securite() as $nom => $valeur) { header("$nom: $valeur"); }
}

/** Paramètre texte d'une table ($_GET, $_POST) : une chaîne de longueur bornée, sinon vide (jamais un tableau, jamais d'erreur). */
function parametre(array $table, string $cle, int $max = 60): string
{
    $v = $table[$cle] ?? '';
    if (!is_string($v)) { return ''; }
    $v = trim($v);
    return (mb_strlen($v) > $max || preg_match('/[\x00-\x1F\x7F]/u', $v) === 1) ? '' : $v;
}

/**
 * Limite d'appels à l'API : au plus $max nouveaux calculs par fenêtre. Protège le quota de la promotion.
 * @param array $etat liste d'horodatages (passée par référence, stockée en session)
 * @return bool vrai si un nouveau calcul est permis (et alors il est compté)
 */
function calcul_permis(array &$etat, int $maintenant, int $max = 12, int $fenetre = 3600): bool
{
    $etat = array_values(array_filter($etat, static fn($t) => $t > $maintenant - $fenetre));
    if (count($etat) >= $max) { return false; }
    $etat[] = $maintenant;
    return true;
}

/**
 * Connexion administrateur : identifiant et mot de passe lus dans le .env (ADMIN_USER, ADMIN_PASSWORD_HASH),
 * le mot de passe n'est jamais stocké en clair. Verrouillage après 5 échecs pendant 15 minutes.
 * @param array $etat ['echecs' => int, 'verrou_jusqua' => int] (stocké en session)
 * @return string 'ok' | 'refuse' | 'verrouille' | 'non_configure'
 */
function tenter_connexion(array &$etat, string $user, string $mdp, string $userAttendu, string $hashAttendu, int $maintenant): string
{
    if ($userAttendu === '' || $hashAttendu === '') { return 'non_configure'; }
    if (($etat['verrou_jusqua'] ?? 0) > $maintenant) { return 'verrouille'; }
    // les deux vérifications sont toujours faites : pas de différence de durée selon l'identifiant
    $userOk = hash_equals($userAttendu, $user);
    $mdpOk = password_verify($mdp, $hashAttendu);
    if ($userOk && $mdpOk) { $etat = ['echecs' => 0, 'verrou_jusqua' => 0]; return 'ok'; }
    $etat['echecs'] = ($etat['echecs'] ?? 0) + 1;
    if ($etat['echecs'] >= 5) { $etat['verrou_jusqua'] = $maintenant + 900; $etat['echecs'] = 0; return 'verrouille'; }
    return 'refuse';
}

function admin_connecte(): bool { demarrer_session(); return ($_SESSION['admin'] ?? false) === true; }

/** Statistiques de l'administration (lecture seule, requêtes préparées sans paramètre utilisateur). */
function stats_admin(PDO $pdo): array
{
    return [
        'lignes' => (int) $pdo->query('SELECT COUNT(*) FROM Fact_Indicateur')->fetchColumn(),
        'sessions' => (int) $pdo->query('SELECT COUNT(DISTINCT id_session) FROM Fact_Indicateur')->fetchColumn(),
        'plus_ancienne' => $pdo->query('SELECT MIN(calcule_le) FROM Fact_Indicateur')->fetchColumn() ?: null,
        'modeles' => $pdo->query("SELECT m.nom_modele AS nom, m.statut_test AS statut, COUNT(f.id_session) AS lignes
            FROM Dim_Modele m LEFT JOIN Fact_Indicateur f USING (id_modele) GROUP BY m.id_modele, m.nom_modele, m.statut_test ORDER BY m.id_modele")->fetchAll(PDO::FETCH_ASSOC),
    ];
}
