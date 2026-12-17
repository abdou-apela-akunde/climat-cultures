# Contrat d'interface DEV ↔ DATA

> Version **1.1.0** — 25/11/2026 — Équipe 7 — **relue côté DATA le 17/12/2026 (Marie-Chrislaine ETAMANDO, DATA 3) ; relecture DEV attendue** (remplace la 1.0.0 du 15/10/2026). Tout changement passe par une Pull Request relue par un membre de **chaque** pôle, et augmente le numéro de version (MAJEUR si un champ change de sens ou disparaît, MINEUR si on ajoute un champ, CORRECTIF pour une précision de texte).
>
> **Historique** — 1.0.0 (15/10) : version initiale, écrite pour SQLite. 1.1.0 (25/11) : base MariaDB, identifiant de session `id_session` (champ ajouté), horizons et verdicts précisés, règle du seuil de gel écrite. Aucun champ des flux A et B ne change de sens. Le 17/12, chaque règle a été comparée au code de `dev` (`simulation.php`, `session_web.php`, `purger.php`, `OpenMeteoClient.php`, `indicateurs.php`, `03_schema_mariadb.sql`) : conforme. Ce fichier est la **seule** version de référence ; `Docs/Analyse/CONTRAT-INTERFACE.md` est l'archive du jalon 1.

## 1. Flux A — DEV → DATA : la série climatique

Le client API (DEV) fournit, pour une commune, un modèle et une période, une liste de jours. Format d'échange : tableau PHP ou CSV UTF-8 avec **en-tête**, séparateur `,`, point décimal.

| Colonne | Type | Unité | Règle |
|---|---|---|---|
| `code_insee` | texte, 5 caractères | | Clé de recherche dans `Dim_Commune`. Jamais en entier : `05023`, pas `5023`. |
| `date` | texte `AAAA-MM-JJ` | | Un jour par ligne, triées par date croissante, sans doublon. |
| `t_min` | décimal ou vide | °C | Vide = valeur manquante. |
| `t_max` | décimal ou vide | °C | Vide = valeur manquante. |
| `t_moy` | décimal ou vide | °C | Fournie par l'API, **informative** : DATA calcule `(t_max + t_min) / 2`. |
| `precip` | décimal ou vide | mm | Somme journalière. Vide = valeur manquante. |
| `modele` | texte | | Identifiant exact de l'API (`MRI_AGCM3_2_S`). Valeur de `Dim_Modele.nom_modele`. |

Règles :
1. **Une valeur manquante reste vide (`null`).** DEV ne la remplace jamais par 0 et ne l'interpole pas.
2. DEV ne filtre pas, ne corrige pas les biais, ne calcule aucun indicateur.
3. Si l'API renvoie **uniquement des valeurs vides** sur la période (cas déjà observé avec EC_Earth3P_HR), DEV lève une erreur `DonneesVides` au lieu de transmettre une série vide : DATA ne doit pas calculer sur du vide.
4. La série couvre des années civiles **entières** (1er janvier au 31 décembre) et reste dans `[1950, 2049]`.
5. Exemple de référence : `Docs/Analyse/test-api/series_exemple.csv` (Paris 75056, 2049, MRI_AGCM3_2_S). Jeu de tests : `DATA/tests/series_test.csv` (le champ `modele` y porte le nom du cas : `TEST_A_SANS_GEL`, etc.).

## 2. Flux B — DATA → DEV : le module de calcul

Fichier : `scripts/lib/indicateurs.php`. DEV appelle, ne réécrit jamais.

| Fonction | Entrée | Sortie |
|---|---|---|
| `calculer_periode(array $jours, array $culture, float $latitude)` | jours du flux A, ligne de `Dim_Culture`, latitude de la commune | `gdd`, `jours_gel`, `jours_stress`, `bilan_hydrique`, `nb_jours`, `nb_jours_manquants` |
| `calculer_horizon(array $serie, array $culture, float $latitude, int $annee_debut, int $annee_fin, float $part_min = 0.95)` | série complète, bornes de l'horizon | moyennes annuelles + `nb_annees_valides`, `nb_jours_manquants` : **une ligne de `Fact_Indicateur`** |

DEV assemble les flux A, B et C dans `scripts/lib/simulation.php` (`lancer_simulation`) : il ne réécrit pas les formules.

Règles de calcul (choix de travail, à confirmer par DATA 2) :
- `Tmoy = (t_max + t_min) / 2`.
- **Décision du 25/11/2026 (seuil de gel).** Jour de gel : `t_min < seuil_gel_c` (strict). Jour de stress : `t_max > seuil_stress_thermique_c` (strict). Un jour exactement au seuil n'est pas compté ; le cas est couvert par le test `TEST_D_SEUIL_EXACT`. Choix de travail de DEV et DATA 3 ; **à confirmer par DATA 2** (si la règle change, modifier `calculer_periode`, `resultats_attendus.csv` et ce paragraphe, avec une nouvelle version).
- GDD : somme de `max(0, Tmoy − t_base_c)`.
- Bilan hydrique : somme de `precip − ET0`, ET0 de Hargreaves (latitude de la **commune**, jour de l'année).
- Valeur manquante : le jour est ignoré pour l'indicateur qui en a besoin et compté dans `nb_jours_manquants`.
- Seuil `NULL` dans le référentiel : l'indicateur vaut `null`, jamais 0.
- Période de végétation : si `periode_debut_mmjj` et `periode_fin_mmjj` sont renseignées, seuls ces jours comptent ; sinon l'année entière (aujourd'hui, aucune période n'est sourcée).
- Une année dont moins de 95 % des jours sont complets est écartée de la moyenne.

Contrat de test : `php scripts/test_indicateurs.php` doit rester à 0 KO. Les résultats attendus sont dans `DATA/tests/resultats_attendus.csv`.

## 3. Flux C — écriture dans la base (MariaDB)

Base de référence : **MariaDB** (`DATA/sql/03_schema_mariadb.sql`). DEV écrit **une ligne par couple et par horizon** dans `Fact_Indicateur` avec une requête préparée PDO :

```sql
INSERT INTO Fact_Indicateur (id_session, id_commune, id_culture, id_temps, id_modele,
                             gdd, jours_gel, jours_stress, bilan_hydrique,
                             nb_annees_valides, nb_jours_manquants, verdict)
VALUES (:s, :co, :cu, :t, :m, :gdd, :gel, :str, :bil, :na, :nm, :v)
ON DUPLICATE KEY UPDATE gdd = VALUES(gdd), …, calcule_le = CURRENT_TIMESTAMP;
```

- **`id_session`** : DEV fournit à chaque écriture et à chaque lecture un jeton aléatoire de **32 caractères hexadécimaux minuscules** (`bin2hex(random_bytes(16))`). Il fait partie de la clé d'unicité `uq_fact (id_session, id_commune, id_culture, id_temps, id_modele)`. Toute lecture est filtrée par `id_session`.
- Les identifiants numériques viennent des dimensions (`SELECT id_commune FROM Dim_Commune WHERE code_insee = ?`).
- Les clés étrangères sont actives par défaut (InnoDB). Pas de `PRAGMA`.
- `verdict` : `favorable`, `a_surveiller` ou `defavorable` (sans accent ni majuscule), ou `NULL` tant que la règle d'attribution n'est pas définie (DATA 2).
- `NULL` = non calculable ; jamais 0.
- Droit à l'effacement : `DELETE FROM Fact_Indicateur WHERE id_session = :s`. Conservation : 30 jours (`calcule_le`), purge par `scripts/purger.php`.

## 3 bis. Données de référence

- `Dim_Temps.horizon` ∈ { `reference` = **1990-2019**, `horizon_2050` = **2020-2049** } : deux périodes de 30 ans sans chevauchement ; l'API s'arrête au 01/01/2050.
- `Dim_Modele.nom_modele` : identifiant exact de l'API. Seul `MRI_AGCM3_2_S` est `valide`.
- Statut d'un seuil : `Dim_Culture.statut_source` ∈ { `non_renseignee`, `a_verifier`, `verifie` } et `Ref_Source_Seuil.statut` ∈ { `a_verifier`, `verifie`, `valeur_absente`, `non_applicable` } : une seule orthographe, `verifie` (harmonisée le 17/12, PR #4).

## 4. Erreurs

| Erreur | Émise par | Sens |
|---|---|---|
| `QuotaDepasse` | client API | HTTP 429 : on ne réessaie pas, on sert le cache ou on affiche un message |
| `ApiIndisponible` | client API | délai dépassé ou HTTP 5xx après 2 nouvelles tentatives |
| `ReponseInvalide` | client API | JSON illisible, champs absents, listes de longueurs différentes |
| `DonneesVides` | client API | toutes les valeurs de la période sont vides |
| résultat `null` | module de calcul | indicateur non calculable (donnée ou seuil absent) |
