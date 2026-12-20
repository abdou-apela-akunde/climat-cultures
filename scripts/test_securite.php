<?php
declare(strict_types=1);
/** Tests de sécurité applicative : paramètres, limite d'appels, connexion admin, en-têtes, pages. Sans base ni API. Usage : php scripts/test_securite.php */
require __DIR__ . '/lib/OpenMeteoClient.php';
require __DIR__ . '/lib/securite.php';
require __DIR__ . '/lib/verdict.php';
$ok = 0; $ko = 0;
function t(string $n, bool $b): void { global $ok, $ko; $b ? $ok++ : $ko++; echo ($b ? '  OK ' : '  KO '), $n, "\n"; }

echo "PARAMÈTRES\n";
t('texte normal conservé et nettoyé', parametre(['c' => ' 51454 '], 'c', 5) === '51454');
t('tableau refusé (jamais d\'erreur)', parametre(['c' => ['x']], 'c') === '');
t('absent : vide', parametre([], 'c') === '');
t('trop long : vide', parametre(['c' => str_repeat('a', 61)], 'c') === '');
t('caractère de contrôle : vide', parametre(['c' => "ab\x00c"], 'c') === '');

echo "LIMITE D'APPELS\n";
$etat = []; $r = [];
for ($i = 0; $i < 13; $i++) { $r[] = calcul_permis($etat, 1000 + $i, 12, 3600); }
t('12 calculs permis, le 13e refusé', count(array_filter($r)) === 12 && $r[12] === false);
t('après la fenêtre, de nouveau permis', calcul_permis($etat, 1000 + 3700, 12, 3600) === true);

echo "CONNEXION ADMINISTRATEUR\n";
$hash = password_hash('un-mot-de-passe-solide', PASSWORD_DEFAULT);
$e = [];
t('non configuré : refusé', tenter_connexion($e, 'a', 'b', '', '', 0) === 'non_configure');
t('bon couple : accepté', tenter_connexion($e, 'equipe', 'un-mot-de-passe-solide', 'equipe', $hash, 0) === 'ok');
$e = [];
t('mauvais mot de passe : refusé', tenter_connexion($e, 'equipe', 'faux', 'equipe', $hash, 0) === 'refuse');
t('mauvais identifiant : refusé', tenter_connexion($e, 'autre', 'un-mot-de-passe-solide', 'equipe', $hash, 0) === 'refuse');
$e = []; $res = [];
for ($i = 0; $i < 5; $i++) { $res[] = tenter_connexion($e, 'equipe', 'faux', 'equipe', $hash, 100); }
t('5e échec : verrouillage', end($res) === 'verrouille');
t('verrouillé même avec le bon mot de passe', tenter_connexion($e, 'equipe', 'un-mot-de-passe-solide', 'equipe', $hash, 200) === 'verrouille');
t('le verrou expire après 15 minutes', tenter_connexion($e, 'equipe', 'un-mot-de-passe-solide', 'equipe', $hash, 100 + 901) === 'ok');

echo "EN-TÊTES\n";
$h = en_tetes_securite();
t('CSP : aucun script externe, pas d\'iframe', str_contains($h['Content-Security-Policy'], "script-src 'self'") && str_contains($h['Content-Security-Policy'], "frame-ancestors 'none'"));
t('nosniff, anti-iframe, politique de référent', $h['X-Content-Type-Options'] === 'nosniff' && $h['X-Frame-Options'] === 'DENY' && isset($h['Referrer-Policy']));
t('message de limite de visiteur sans détail technique', str_contains(message_erreur_api(new LimiteVisiteur('x')), 'beaucoup de calculs'));

echo "PAGES (serveur PHP local)\n";
$racine = dirname(__DIR__);
$php = escapeshellarg(PHP_BINARY);
$serveur = function (array $env, int $port) use ($php, $racine) {
    $e = ''; foreach ($env as $k => $v) { $e .= "$k=" . escapeshellarg($v) . ' '; }
    return proc_open("$e$php -S 127.0.0.1:$port -t " . escapeshellarg($racine . '/App/public'), [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $p);
};
$jar = tempnam(sys_get_temp_dir(), 'cc');
$req = function (int $port, string $chemin, ?array $post = null) use ($jar): array {
    $c = curl_init("http://127.0.0.1:$port/index.php?$chemin");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 10]);
    if ($post !== null) { curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $r = (string) curl_exec($c); $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE); $n = (int) curl_getinfo($c, CURLINFO_HEADER_SIZE);
    curl_close($c);
    return [$code, substr($r, 0, $n), substr($r, $n)];
};
$p1 = $serveur(['APP_DEMO' => '1', 'ADMIN_USER' => 'equipe', 'ADMIN_PASSWORD_HASH' => $hash], 8793);
$p2 = $serveur(['APP_DEMO' => '1'], 8794);
usleep(800000);
[$c, $head] = $req(8793, '');
t('en-têtes de sécurité envoyés sur la page d\'accueil', $c === 200 && stripos($head, 'Content-Security-Policy') !== false && stripos($head, 'X-Frame-Options: DENY') !== false);
t('commune en tableau : 400, pas d\'erreur 500', $req(8793, 'page=resultat&commune[]=x&culture=y')[0] === 400);
t('page en tableau : retombe sur l\'accueil', $req(8793, 'page[]=x')[0] === 200);
t('page inconnue : 404', $req(8793, 'page=inconnue')[0] === 404);
[$c, $head] = $req(8793, 'page=admin');
t('admin sans connexion : redirigé vers la connexion', $c === 303 && stripos($head, 'page=connexion') !== false);
[$c, , $corps] = $req(8793, 'page=connexion');
t('formulaire de connexion affiché', $c === 200 && str_contains($corps, 'type="password"'));
preg_match('/name="csrf" value="([0-9a-f]+)"/', $corps, $m); $csrf = $m[1] ?? '';
t('connexion sans jeton CSRF : refusée', $req(8793, 'page=connexion', ['identifiant' => 'equipe', 'mot_de_passe' => 'un-mot-de-passe-solide'])[0] === 400);
t('mauvais mot de passe : 401', $req(8793, 'page=connexion', ['csrf' => $csrf, 'identifiant' => 'equipe', 'mot_de_passe' => 'faux'])[0] === 401);
[$c, $head] = $req(8793, 'page=connexion', ['csrf' => $csrf, 'identifiant' => 'equipe', 'mot_de_passe' => 'un-mot-de-passe-solide']);
t('bon mot de passe : redirigé vers l\'administration', $c === 303 && stripos($head, 'page=admin') !== false);
t('purge en GET refusée (POST + CSRF obligatoires)', in_array($req(8793, 'page=admin_purger')[0], [400, 503], true));
file_put_contents($jar, '');   // nouvelle session : le cookie du serveur précédent ne doit pas servir
[, , $corps2] = $req(8794, 'page=connexion');
preg_match('/name="csrf" value="([0-9a-f]+)"/', $corps2, $m2);
[$c, , $corps3] = $req(8794, 'page=connexion', ['csrf' => $m2[1] ?? '', 'identifiant' => 'equipe', 'mot_de_passe' => 'un-mot-de-passe-solide']);
t('administration non configurée : aucune connexion possible', $c === 401 && str_contains($corps3, 'pas activé'));
foreach ([$p1, $p2] as $p) { if (is_resource($p)) { proc_terminate($p); proc_close($p); } }
@unlink($jar);

echo "\n$ok OK, $ko KO\n";
exit($ko === 0 ? 0 : 1);
