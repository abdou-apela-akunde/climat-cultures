# Modèle de données — schéma en étoile (J2, corrigé)

> Pôle DATA — Équipe 7. **Version 2.0 du 25/11/2026** (remplace la 1.0 du 15/10, écrite pour SQLite). Une seule base de référence : **MariaDB** (AlwaysData). Le détail des décisions de DATA 3 est dans `J2-conception-DATA3.md` et `DECISIONS-DATA3.md` ; ce document en donne la vue d'ensemble et lie le modèle au code.
> Script : `DATA/sql/03_schema_mariadb.sql`. Requêtes : `DATA/requetes_etoile.sql`. Tests : `scripts/test_bdd.php` (base de test MariaDB) et `scripts/test_simulation.php`.

## 1. Principe

- **Une table de faits** (`Fact_Indicateur`) entourée de **4 dimensions** : `Dim_Commune`, `Dim_Culture`, `Dim_Temps`, `Dim_Modele`, plus une table de sourçage `Ref_Source_Seuil` (DATA 1).
- **Les séries climatiques brutes ne sont pas stockées.** Elles arrivent de l'API en mémoire ; seuls les indicateurs calculés sont conservés. Le cache de séries est temporaire (`CONCEPTION-DEV.md`).
- **Grain** : une ligne = **une session × une commune × une culture × un horizon × un modèle**. Les indicateurs sont des **moyennes annuelles sur l'horizon** (30 ans).
- **Anti-doublon** : `UNIQUE uq_fact (id_session, id_commune, id_culture, id_temps, id_modele)`. La clé primaire numérote la ligne sans regarder son contenu ; c'est la contrainte `UNIQUE` qui interdit deux fois la même simulation pour la même session.
- **Calcul à la demande** (choix d'équipe du 21/11/2026) : chaque visiteur déclenche ses calculs sous son identifiant de session. Le code correspondant est `scripts/lib/simulation.php`.

```mermaid
erDiagram
    Dim_Commune ||--o{ Fact_Indicateur : "id_commune"
    Dim_Culture ||--o{ Fact_Indicateur : "id_culture"
    Dim_Temps   ||--o{ Fact_Indicateur : "id_temps"
    Dim_Modele  ||--o{ Fact_Indicateur : "id_modele"
    Dim_Culture ||--o{ Ref_Source_Seuil : "id_culture"
    Fact_Indicateur {
        int id_indicateur PK
        char32 id_session
        int id_commune FK
        int id_culture FK
        int id_temps FK
        int id_modele FK
        decimal gdd
        decimal jours_gel
        decimal jours_stress
        decimal bilan_hydrique
        int nb_annees_valides
        int nb_jours_manquants
        varchar verdict
        datetime calcule_le
    }
    Dim_Commune { int id_commune PK
        varchar5 code_insee UK
        varchar nom
        decimal latitude
        decimal longitude
        int altitude_m }
    Dim_Culture { int id_culture PK
        varchar nom UK
        decimal t_base_c
        decimal gdd_maturite_cj
        decimal seuil_gel_c
        decimal seuil_stress_thermique_c
        varchar statut_source }
    Dim_Temps { int id_temps PK
        varchar horizon UK
        int annee_debut
        int annee_fin }
    Dim_Modele { int id_modele PK
        varchar nom_modele UK
        varchar statut_test }
```

## 2. Les tables

| Table | Rôle | Clé | Remarques |
|---|---|---|---|
| `Dim_Commune` | 16 communes de l'échantillon | `id_commune` ; `code_insee` unique | `code_insee` en `VARCHAR(5)` (Briançon = `05023`) ; `CHECK` sur la longueur et sur les bornes de latitude / longitude. Altitude de la commune ≠ altitude de la maille de l'API (l'API renvoie la maille la plus proche). Altitudes et coordonnées à confirmer par DATA 1. |
| `Dim_Culture` | 10 cultures et leurs seuils | `id_culture` ; `nom` unique | `NULL` = valeur absente (olivier : `gdd_maturite_cj`). `periode_debut_mmjj` / `periode_fin_mmjj` restent `NULL` tant qu'aucune source n'existe. `statut_source` : `non_renseignee`, `a_verifier`, `verifiee`. **Les seuils ne sont pas validés.** |
| `Dim_Temps` | Horizons de 30 ans | `id_temps` ; `horizon` unique | `reference` = 1990-2019, `horizon_2050` = 2020-2049. `CHECK annee_fin <= 2049` : l'API s'arrête au 01/01/2050. |
| `Dim_Modele` | Modèles climatiques | `id_modele` ; `nom_modele` unique | Identifiant exact de l'API. `statut_test` : `valide`, `a_tester`, `donnees_vides`. Seul `MRI_AGCM3_2_S` est `valide`. |
| `Ref_Source_Seuil` | Sourçage seuil par seuil (DATA 1) | `id_source` ; unique (culture, paramètre, source) | **Vide à ce jour.** Une ligne par culture et paramètre : valeur, unité, source, URL, date de consultation, confiance, statut. |
| `Fact_Indicateur` | Indicateurs calculés | `id_indicateur` ; `uq_fact` sur 5 colonnes | Décimaux, pas entiers (11,4 jours de gel par an). `NULL` = non calculable, jamais 0. `nb_annees_valides` et `nb_jours_manquants` rendent visibles les données incomplètes. |

## 3. Décisions et écarts avec les contributions J1

1. **Un seul SGBD : MariaDB.** Le script SQLite du 15/10 (`creation_bdd.sql`, tables `Session` / `Consultation`) est abandonné et supprimé du dépôt, pour qu'une chose écrite soit une chose exécutée. Le schéma a été exécuté sur AlwaysData le 24/11 (preuves : dossier `PREUVES-J2-DATA3`).
2. **`Dim_Temps` au niveau de l'horizon, pas de l'année.** Une ligne de faits couvre un horizon entier ; les 30 années individuelles ne sont pas stockées (on garde la moyenne et le nombre d'années retenues). Pour des courbes année par année, il faudrait changer le grain.
3. **RGPD : `id_session` dans la table de faits** (option A de DATA 3), parce que le calcul est à la demande. L'option B (tables `Session` et `Consultation`) n'est pas reprise.
4. **Colonnes de `Dim_Culture`** : noms de DATA 1 (`t_base_c`, `seuil_gel_c`, `seuil_stress_thermique_c`, `besoin_eau_mm`), plus `gdd_maturite_cj`, `t_opt_min_c`, `t_opt_max_c`.

## 4. Conception RGPD

| Question | Choix |
|---|---|
| Quelles données personnelles ? | Aucune donnée nominative. L'identifiant de session (`id_session`, 32 caractères hexadécimaux aléatoires) est un identifiant en ligne : on le traite comme une donnée personnelle pseudonymisée. |
| Ce qu'on ne collecte pas | Nom, e-mail, adresse IP, géolocalisation, séries brutes. Aucun traceur tiers. |
| Finalité | Afficher au visiteur les résultats de sa propre simulation. |
| Isolation | Toute lecture et toute écriture est filtrée par `id_session` ; la clé `UNIQUE` le contient. |
| Droit à l'effacement | `DELETE FROM Fact_Indicateur WHERE id_session = :s` (`effacer_session()`), puis DEV oublie l'identifiant (`session_destroy`). Testé le 24/11 sur AlwaysData. |
| Durée de conservation | **30 jours** après `calcule_le`, puis purge (`purger_anciennes_lignes()`, `php scripts/purger.php`, à planifier chaque jour). Durée proposée par DATA 3, **à valider par l'équipe**. |
| Sécurité | Requêtes préparées ; identifiants de la base et clé API dans `.env`, jamais dans le dépôt ; compte applicatif limité à `SELECT / INSERT / UPDATE / DELETE`. |
| Information du visiteur | Mention sur le site : quelles données, pourquoi, 30 jours, comment les effacer (DEV). |

## 5. Points à valider par l'équipe

| Point | Qui | Statut |
|---|---|---|
| Décisions §3 (MariaDB seule, grain par horizon, RGPD dans les faits) | équipe | retenu le 25/11 par DATA 3 et Abdou ; à relire par les autres dans la PR |
| Durée de purge : 30 jours | équipe | proposition |
| Quota Open-Meteo : le calcul à la demande doit rester sous 10 000 appels pondérés par jour et par adresse. Atténuation : le cache est indépendant de la session (au plus 16 communes × 2 horizons × modèles retenus appels réels sur 30 jours). À chiffrer avec un test réel | DEV | ouvert |
| Modèles : `EC_Earth3P_HR` à retester sur les 16 communes ; `CMCC_CM2_VHR4` non testé | DATA 3 + DEV | à tester |
| Sourçage : `Ref_Source_Seuil` vide ; seuils non validés | DATA 1 | ouvert |
| Règle du `verdict` : la colonne existe, la règle n'est pas définie (la colonne reste `NULL`) | DATA 2 | ouvert |
| Évapotranspiration : `et0_fao_evapotranspiration_sum` de l'API semble plus élevée que Hargreaves ; à vérifier avant d'afficher le bilan hydrique | DATA 2 | ouvert |
| Part minimale de jours valides pour retenir une année (0,95 dans le code) | DATA 2 | choix de travail |
| Maquettes : étiquette « Période de référence » (1990-2019), pas « Situation actuelle » ; « Modifier ma recherche » ; « Commune inconnue » avec liste fermée de 16 communes ; « Fourchette entre modèles » marquée « bientôt » (Q4 la permet) | équipe | décidé, à valider |

## 6. Vérifier

```
php scripts/init_db.php --confirmer   # crée les tables et charge les données d'amorçage (efface les tables existantes)
sh scripts/run_tests.sh               # calcul, client API, simulation ; test_bdd.php si une base de test est configurée
```
Attendu après `init_db.php` : 16 communes, 10 cultures, 2 horizons, 3 modèles, `Ref_Source_Seuil` et `Fact_Indicateur` vides.
