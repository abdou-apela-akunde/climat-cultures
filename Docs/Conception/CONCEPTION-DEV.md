# Conception technique DEV (J2)

> Équipe 7 — **version 1.1 du 25/11/2026** (remplace la 1.0 du 15/10 : SQLite et pré-calcul abandonnés). Choix de travail à valider avec le pôle DEV. Contrat avec DATA : `CONTRAT-INTERFACE.md`. Base : `MODELE-DONNEES.md`.

## 1. Architecture

**Principe : on calcule à la demande, sous l'identifiant du visiteur** (choix d'équipe du 21/11/2026). Quand un visiteur lance une simulation, le serveur interroge Open-Meteo (ou son cache), calcule les indicateurs des deux horizons, les écrit dans `Fact_Indicateur` sous son `id_session`, puis les lit pour les afficher. Le site dépend donc de l'API au moment de la visite : les écrans « Chargement » et « Service indisponible » sont de vrais cas d'usage.

```mermaid
flowchart LR
    NAV[Navigateur] --> SITE[Pages PHP<br/>PDO, requêtes préparées]
    SITE -->|lancer_simulation| SIM[simulation.php]
    SIM -->|flux A : séries| CLI[OpenMeteoClient<br/>cache fichier]
    CLI --> API[Open-Meteo Climate API]
    SIM --> CALC[indicateurs.php<br/>module DATA]
    SIM -->|flux C : UPSERT| DB[(MariaDB<br/>schéma en étoile)]
    DB --> SITE
```

| Élément | Choix | Pourquoi |
|---|---|---|
| Langage | PHP 8.x, PDO | Disponible sur AlwaysData, clé API gardée côté serveur. |
| Base | **MariaDB** (AlwaysData), base partagée de l'équipe | Schéma exécuté et prouvé le 24/11 (DATA 3). SQLite est abandonné : une seule base dans le dépôt. |
| Connexion | Variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` dans `.env` | Jamais dans le dépôt. `.env.example` documente les noms. `scripts/lib/db.php` les lit. |
| Clé API | `OPENMETEO_API_KEY` dans `.env` | Le navigateur ne voit jamais la clé. Le `.env` reste hors du dossier public et hors de git. |
| Session | Jeton de 32 caractères hexadécimaux (`nouvelle_session()`) | Isole les simulations de chaque visiteur (RGPD). |
| Appel de l'API | Côté serveur uniquement | |
| Quota | Le cache est indexé par commune, modèle et période, **pas par session** : deux visiteurs qui demandent la même commune partagent les mêmes appels | Au plus 16 communes × 2 horizons × modèles retenus appels réels par période de cache (30 jours). À confirmer par un test réel. |
| Front | HTML/CSS + un peu de JS, pas de framework | Équipe réduite. |

Volume : une simulation = 2 lignes de faits (un par horizon) ; une série de 30 ans sert aux 10 cultures. Les lignes de plus de 30 jours sont purgées.

Arborescence :
```
climat-cultures/
├── DATA/sql/03_schema_mariadb.sql, requetes_etoile.sql, tests/
├── Docs/Conception/        ce dossier
├── scripts/
│   ├── lib/                OpenMeteoClient.php, indicateurs.php, simulation.php, db.php
│   ├── init_db.php, simuler.php, purger.php, test_*.php
│   └── page-statique/      seul dossier servi par AlwaysData (www/)
└── .env.example            (le vrai .env n'est jamais commité)
```
⚠ À terme, seules les pages du site doivent être dans le dossier servi ; `scripts/lib` et la base restent au-dessus.

## 2. Conception du client API

| Sujet | Décision |
|---|---|
| Endpoint | `https://customer-climate-api.open-meteo.com/v1/climate` avec `apikey` (clé de la promotion). Sans clé : `climate-api.open-meteo.com`, quota par IP. |
| Paramètres | `latitude`, `longitude` (de `Dim_Commune`), `models` (un seul par appel), `start_date`, `end_date`, `daily=temperature_2m_max,temperature_2m_min,temperature_2m_mean,precipitation_sum`. |
| Découpage | Un appel = une commune, un modèle, un horizon complet (30 ans). Le coût d'un appel croît avec la durée : on ne boucle pas année par année. |
| Données | Période limitée à 1950-2049. Les valeurs sont brutes (biais du modèle) : on n'exploite que la tendance, jamais une valeur absolue comme prévision. |
| Cache | Fichier JSON par couple (latitude, longitude, modèle, période), hors dossier public, durée 30 jours. La clé API n'est jamais écrite dans le cache. |
| Délais | 5 s de connexion, 20 s au total. |
| Nouvelles tentatives | 2 (après 1 s puis 3 s) sur erreur réseau ou HTTP 5xx. Aucune sur 429 ni 4xx. |
| Quota | Sur 429 la simulation s'arrête avec `QuotaDepasse` : le site affiche un message et ne réessaie pas ; le cache évite de refaire les appels déjà réussis. |
| Validation | `daily` présent, quatre variables de même longueur que `time`. Sinon `ReponseInvalide`. |
| Données vides | Toutes les valeurs nulles : `DonneesVides` (cas observé avec EC_Earth3P_HR). La simulation est refusée avec un message clair, rien n'est écrit. |
| Valeurs manquantes isolées | Conservées `null`, transmises à DATA. |
| Sécurité | Les messages d'erreur ne contiennent jamais l'URL (qui contient la clé). |

Code : `scripts/lib/OpenMeteoClient.php`. Tests : `scripts/test_client.php` (réponses simulées, aucun appel réel).

## 3. Plan de test

| Niveau | Quoi | Comment | État |
|---|---|---|---|
| Base (MariaDB de test) | contraintes (`uq_fact`, FK, CHECK), isolation par session, effacement, purge 30 jours, UPSERT, décimaux et NULL, simulation de bout en bout | `php scripts/test_bdd.php` avec `DB_TEST_*` (base finissant par `_test`) | **écrit, pas encore exécuté** : à lancer sur AlwaysData |
| Calcul | 4 cas imposés (année sans gel, canicule, valeur manquante, seuil exact) + ET0 + seuil absent + moyenne d'horizon | `php scripts/test_indicateurs.php`, attendus dans `DATA/tests/resultats_attendus.csv` | 23 OK |
| Client API | réponse nominale, cache, nulls, 429, 4xx, 5xx avec reprise, JSON invalide, vide, clé absente des messages | `php scripts/test_client.php` | 16 OK |
| Simulation (sans base) | API simulée → calcul : une ligne par horizon, valeurs MariaDB en texte, modèle vide, quota, jeton de session, découpage du script SQL | `php scripts/test_simulation.php` | 17 OK |
| Réel | un appel réel sur Paris 2049 (déjà fait le 10/10) puis une simulation réelle | `php scripts/simuler.php --commune=75056 --culture="Maïs grain" --modele=MRI_AGCM3_2_S` | **à faire** avec la nouvelle clé |
| Déploiement | la page affiche une ligne lue en base sur AlwaysData | ouvrir la page de test | **à faire** |
| Interface (J3) | affichage des 4 indicateurs, états vide / erreur / chargement | parcours des maquettes | J3 |

Tout lancer : `sh scripts/run_tests.sh` (0 KO partout ; une suite sans base de test est signalée « ignorée », elle ne compte pas comme réussie).

## 4. Base partagée sur AlwaysData

1. Sur le serveur, dans le dépôt cloné : `git pull` sur la branche voulue.
2. Créer le fichier `.env` **à partir de `.env.example`**, hors du dossier public, avec `chmod 600`. Y mettre les identifiants de la base et la clé API (nouvelle clé : l'ancienne est à considérer comme exposée).
3. Si la base contient déjà des données à conserver : s'arrêter. `php scripts/init_db.php --confirmer` **supprime puis recrée les tables** ; la base est partagée, prévenir l'équipe avant (bloc 0 du script SQL : comptage des lignes).
4. Vérifier : le script affiche le nombre de lignes de chaque table (16, 10, 2, 3, 0, 0).
5. Test réduit : `php scripts/simuler.php --commune=75056 --culture="Maïs grain" --modele=MRI_AGCM3_2_S`, puis contrôler 2 lignes dans `Fact_Indicateur`.
6. Planifier la purge chaque jour (tâche planifiée AlwaysData) : `php scripts/purger.php`.
7. Les tests de base utilisent une **autre** base (nom finissant par `_test`) : jamais la base de l'équipe.

## 5. Document de conception : écrans et données

Référence visuelle : maquettes Figma « Climix » (6 écrans mobile 390 px, 9 écrans bureau 1280 px), exportées dans `Docs/Maquettes/`.

| Écran (maquettes) | Données lues | Requête |
|---|---|---|
| Accueil | rien | |
| Sélection, suggestions | `Dim_Commune` (nom, département), `Dim_Culture` (nom), horizons de `Dim_Temps` | listes simples |
| Sélection, commune inconnue | aucune correspondance dans `Dim_Commune` | recherche sur `nom` ; liste fermée de 16 communes |
| Résultat | les 2 horizons d'un couple commune / culture / modèle, et leur différence (« environ 12 jours de gel en moins ») | Q1, différence calculée en PHP ou Q2 |
| Fourchette entre modèles (« bientôt ») | un fait par modèle | Q4, quand l'équipe décide de l'afficher |
| Méthode & sources | texte fixe | |
| Chargement | attente du calcul à la demande (appel API puis écriture) | |
| Service indisponible | base illisible, API indisponible ou quota atteint | exception PDO |
| Aucune donnée | aucun fait pour ce couple et cette session (simulation pas encore lancée, ou modèle sans données) | Q1 sans résultat ; Q6 pour la liste des trous |
| Paramètres invalides | commune, culture ou horizon absent des dimensions | vérification avant la requête |

Règles d'affichage tirées des maquettes et de la base :
- Un indicateur `null` s'affiche « non disponible », jamais 0.
- Bandeau « données incomplètes » (ajouté aux maquettes le 17/10) : affiché seulement si `nb_jours_manquants` > 0.
- L'écran Résultat montre les 4 indicateurs, chacun dans une carte avec graphique à 2 barres (période de référence / horizon 2050) et son tableau : jours de gel, degrés-jours (GDD), jours de stress thermique, déficit en eau. Le bilan hydrique est présenté comme un déficit (valeur positive) ; si le bilan est excédentaire, l'écran devra le dire autrement. Valeurs de démonstration fictives.
- Verdict : `favorable` = « Culture adaptée », `a_surveiller` = « Culture encore viable, à surveiller », `defavorable` = « Culture en difficulté ». Une carte « Les trois verdicts possibles » les explique. La règle de calcul du verdict reste à définir (DATA 2).
- « Aucune donnée » : le bouton renvoie à la recherche (« Modifier ma recherche ») : la base n'a que deux horizons.
- L'étiquette « Situation actuelle » est remplacée partout par « Période de référence » (1990-2019).
- Écarts restants maquettes / base : voir `MODELE-DONNEES.md` §5.
