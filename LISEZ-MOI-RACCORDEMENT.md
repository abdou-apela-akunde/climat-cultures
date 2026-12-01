# Raccordement serveur (DEV-A) ↔ vues (DEV-B)

Les vues d'Abdelwadoud sont dans `App/` (branche `sprint1-interface`). Ce paquet les branche sur la base, sans toucher à `App/vues/` ni aux CSS.

## Fichiers à ajouter (ou remplacer) dans la branche d'intégration
- `App/public/index.php` : **remplace** celui d'Abdelwadoud. Seuls changements : lecture en base à la place des données fictives, écrans d'erreur 400/404/503, route `effacer` (POST + CSRF). Le mode démo (`APP_DEMO=1`) garde ses données fictives. À faire valider par lui.
- `scripts/lib/pont_vues.php` : traduit le résultat de la base vers la forme attendue par les vues.
- `scripts/lib/session_web.php` : session, jeton CSRF, `.env`. Il ne définit pas `e()` ni `nombre()`, qui sont dans `App/vues/outils.php`.
- `scripts/test_pont.php` et `scripts/run_tests.sh` (5 suites : indicateurs, client, simulation, pont, bdd).

## Fichiers devenus inutiles (à supprimer avec `git rm`)
`public/` (anciennes pages provisoires), `scripts/lib/web.php`, `scripts/lib/donnees_fictives.php`, `scripts/test_resultat.php`.

## À demander à Abdelwadoud
Un bouton « Effacer mes données » sur la page de résultat (droit à l'effacement) :
```php
<form method="post" action="index.php?page=effacer">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <button type="submit">Effacer mes données</button>
</form>
```
La variable `$csrf` est déjà fournie à la vue de résultat.

## Site AlwaysData
Racine du site : `/www/climat-cultures/App/public` (et non `public`). `.env` dans `~/.env`.

## Affichage
La vue arrondit les jours de gel à l'entier (16,7 s'affiche 17). La base garde la décimale.
