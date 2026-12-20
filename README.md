# Climat & Cultures

Application web qui croise des projections climatiques (Open-Meteo) et des seuils agronomiques pour aider agriculteurs, collectivités et coopératives à anticiper quelles cultures resteront viables dans une commune, à l'horizon 2050.

Projet réalisé dans le cadre de la SAÉ 3.01 (BUT Informatique 2, IUT Créteil-Vitry, UPEC), équipe 7.

> Les résultats sont des **projections** issues de modèles climatiques, pas des prédictions. Les valeurs brutes des modèles sont biaisées : seule la tendance est exploitable.

## Équipe

| Nom | Pôle |
|---|---|
| Abdelwadoud ALLOUNE | DEV |
| Abdou APELA AKUNDE | DATA (avec des travaux DEV) |
| Aïcha DABO | DATA |
| Amina DJAYJI | DATA |
| Marie-Chrislaine ETAMANDO | DATA |

## Organisation

- Communication : Microsoft Teams
- Suivi des tâches : GitHub Projects, et `Docs/SUIVI.md` (cahier de suivi)
- Git : une branche par sujet, `dev` pour l'intégration, `main` pour les rendus. Les Pull Requests sont relues par au moins un autre membre. Les rendus sont marqués par les tags `jalon-1` à `jalon-5`.

## Stack

- PHP 8 avec PDO
- **MariaDB** (une seule base, sur AlwaysData) ; schéma en étoile dans `DATA/sql/03_schema_mariadb.sql`
- Appels à l'API Open-Meteo côté serveur uniquement, avec un cache
- Calcul à la demande : chaque visiteur a une session (`id_session`), ses lignes sont effaçables et purgées après 30 jours
- Hébergement : AlwaysData (site PHP)

Site en ligne : https://djayjiamina.alwaysdata.net (racine du site : `App/public`)

## Structure du dépôt

```
App/
  public/           point d'entrée du site (index.php) et feuilles de style
  vues/             écrans (accueil, sélection, résultat, méthode, états d'erreur)
DATA/
  sql/              schéma MariaDB et sourçage des seuils
  tests/            série de test et résultats attendus
  requetes_etoile.sql  six requêtes en étoile, filtrées par session
Docs/
  Analyse/          document d'analyse, contributions DATA, cahier de réponses
    test-api/       test de l'API Open-Meteo : commande, réponse, CSV d'exemple, captures
  Maquettes/        captures des maquettes (5 écrans)
  Rapport/          rapport final, à venir
  Test-PHP/         capture de la page de test PHP
  CHARTE-IA.md      charte d'usage de l'IA
  JOURNAL-IA.md     journal d'usage de l'IA
  SUIVI.md          cahier de suivi
scripts/
  lib/              client API, calcul des indicateurs, simulation, raccordement aux vues
  run_tests.sh      lance les cinq suites de tests
  purger.php        supprime les lignes de plus de 30 jours
  page-statique/    pages de test du jalon 1
```

## Lancer en local

Il faut PHP 8 avec le pilote MySQL de PDO et une base MariaDB.

```
cp .env.example .env        # puis renseigner les valeurs
php scripts/init_db.php --confirmer   # crée les tables (efface les existantes)
php -S localhost:8000 -t App/public
```

Sans base ni clé API, le mode démonstration (`APP_DEMO=1`) affiche des données fictives : `APP_DEMO=1 php -S localhost:8000 -t App/public`.

Tests : `sh scripts/run_tests.sh` (cinq suites ; celle de la base exige une base de test dont le nom finit par `_test`, sinon elle est ignorée).

## Configuration et secrets

Aucun secret n'est versionné. Copier `.env.example` en `.env` et renseigner les valeurs. Le fichier `.env` est ignoré par Git. Sur AlwaysData, les mêmes variables se déclarent dans la configuration du site.

| Variable | Rôle |
|---|---|
| `OPENMETEO_API_KEY` | Clé Open-Meteo de la promotion |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Connexion à la base MariaDB |
| `DB_TEST_HOST`, `DB_TEST_NAME`, `DB_TEST_USER`, `DB_TEST_PASS` | Base de test (nom finissant par `_test`, différent de `DB_NAME`) |

Sur le serveur, le `.env` se place dans le dossier personnel (`~/.env`), hors du dossier servi. Les scripts et les pages le cherchent dans le dépôt, puis deux niveaux au-dessus.

## Avancement

- J0 : dépôt, charte IA, page statique en ligne.
- J1 (analyse) : document d'analyse, cahier de réponses, contributions DATA 1, 2 et 3, test de l'API et export CSV, maquettes, cahier de suivi, journal IA.
- J2 (conception) : schéma MariaDB, module de calcul, client API, contrat d'interface, tests ; corrigé après le retour du jalon 2.
- J3 (sprint 1, tag `sprint1`) : chaîne de bout en bout en ligne (commune × culture → jours de gel pour la période de référence et l'horizon 2050, avec le statut du seuil), cinq suites de tests, droit à l'effacement côté serveur.
- J4 (sprint 2, rendu le 20/12/2026) : quatre indicateurs (jours de gel, degrés-jours, jours de forte chaleur, bilan hydrique) calculés sur trois modèles climatiques validés, avec moyenne et fourchette ; verdict justifié (le plus prudent des modèles, « indicatif » tant que les seuils ne sont pas vérifiés) ; messages d'erreur de l'API par cas ; limite de calculs par visiteur, en-têtes de sécurité, espace d'administration protégé (mot de passe hashé, verrouillage) ; interface accessible avec graphiques en SVG et bouton « Effacer mes données » ; sept suites de tests (162 tests).
- Limites connues : règle du verdict à faire valider par DATA 2 ; plafond du maïs présent en base mais pas appliqué au calcul ; seuils et ET0 « à vérifier » ; cartes, décalage des zones de culture à 2050 et courbes annuelles non réalisés.
- Pour exécuter les tests : `sh scripts/run_tests.sh` (la suite `test_bdd` demande une base de test, voir `.env.example`).

## Données et crédits

- Projections climatiques : [Open-Meteo Climate API](https://open-meteo.com), licence CC BY 4.0.
- Seuils agronomiques : référentiel d'amorçage fourni par l'enseignement. Les seuils du MVP (blé tendre, maïs grain, vigne) sont sourcés (`DATA/sql/04_data1_ref_source_seuil.sql`) mais restent au statut « à vérifier » tant que l'équipe ne les a pas validés ; l'application l'affiche.

## Usage de l'IA

L'équipe utilise l'IA comme copilote, en respectant la charte `Docs/CHARTE-IA.md`. Chaque usage significatif est déclaré dans `Docs/JOURNAL-IA.md`. L'IA n'est jamais une source des données agronomiques.
