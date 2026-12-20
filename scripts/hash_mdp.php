<?php
declare(strict_types=1);
/**
 * Fabrique la ligne à mettre dans ~/.env pour le compte administrateur.
 * Usage : php scripts/hash_mdp.php   (le mot de passe est saisi puis lu sur l'entrée standard : il n'apparaît pas dans l'historique)
 */
fwrite(STDERR, "Mot de passe administrateur (12 caractères minimum) : ");
$mdp = trim((string) fgets(STDIN));
if (mb_strlen($mdp) < 12) { fwrite(STDERR, "Trop court.\n"); exit(1); }
echo 'ADMIN_PASSWORD_HASH=' . password_hash($mdp, PASSWORD_DEFAULT) . "\n";
fwrite(STDERR, "Ajoutez cette ligne dans ~/.env, avec ADMIN_USER=<identifiant>.\n");
