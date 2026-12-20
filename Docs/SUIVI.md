# Cahier de suivi — Équipe 7

> SAÉ 3.01 « Climat & Cultures ». Document vivant : on ajoute une ligne à chaque tâche, décision ou problème. À mettre à jour à chaque séance.

## Équipe
| Membre | Parcours | Remarque |
|---|---|---|
| Abdelwadoud ALLOUNE | DEV | |
| Abdou APELA AKUNDE | DATA | Participe aussi aux travaux DEV |
| Aicha DABO | DATA | |
| Amina DJAYJI | DATA | |
| Marie-Chrislaine ETAMANDO | DATA | |

Outils : GitHub (dépôt, branches, Pull Requests, Projects) et Teams (échanges).
Règles : une branche par sujet, une Pull Request relue par au moins un autre membre avant de merger, tags `jalon-1` à `jalon-5`.

## Tâches
| Date | Qui | Tâche | Statut | Livrable / lien |
|---|---|---|---|---|
| 10/10 | Abdou | Test de l'API Open-Meteo (Paris, 2049, MRI_AGCM3_2_S) et export en CSV | Fait | `Docs/Analyse/test-api/`, `series_exemple.csv` |
| 10/10 | Abdou | Page statique de test déployée sur AlwaysData | Fait | djayjiamina.alwaysdata.net |
| 10/10 | Amina DJAYJI (DATA 1) | Contribution DATA 1 : inventaire du référentiel des 10 cultures, paramètres agronomiques et état des sources | Fait | `Docs/Analyse/J1_DATA1_Referentiel_Cultures_Climat_Cultures.pdf` |
| 10/10 | Aicha DABO (DATA 2) | Contribution DATA 2 : formules des indicateurs (jours de gel, GDD, stress thermique, bilan hydrique) et trois cas de test | Fait | `Docs/Analyse/DABO_Contribution.pdf` |
| 10/10 | Marie-Chrislaine ETAMANDO (DATA 3) | Contribution DATA 3 : dimensions nécessaires (`Dim_Culture`, `Dim_Commune`, `Dim_Temps`, `Dim_Modele`, `Fact_Indicateur`) | Fait | `Docs/Analyse/J1-dimensions-DATA3.pdf` |
| 10/10 | Abdou | Document d'analyse (premier jet complet, contributions DATA 1, 2 et 3 intégrées) | Fait, à relire | Document d'analyse |
| 13/10 | Abdou | Page PHP de test (PHP 8.4, SQLite PDO disponible) | Fait | `scripts/page-statique/test.php` |
| 13/10 | Abdou | Charte et journal IA mis à jour pour 5 membres | En cours | `Docs/CHARTE-IA.md`, `Docs/JOURNAL-IA.md` |
| 04/10 | Amina DJAYJI (DATA 1) | Sourcer les seuils des cultures retenues (blé tendre, maïs grain, vigne) : valeur, unité, source, date de consultation | Fait le 01/12 (statut `a_verifier`, voir ligne du 01/12) | Contribution DATA 1, §8 « Décisions ouvertes » |
| 08/10 | Aicha DABO (DATA 2) | Confirmer les règles de calcul : cas limites et valeurs manquantes (§5 de DATA 2), et calcul de la température moyenne (écart entre sa formule et la variable de l'API relevé à l'intégration) | À faire | Contribution DATA 2, §5, et `SUIVI.md` (décisions du 13/10) |
| 05/10 | Marie-Chrislaine ETAMANDO (DATA 3) avec Amina DJAYJI (DATA 1) | Valider la structure finale de `Dim_Culture` : colonnes manquantes (`gdd_maturite`, températures optimales) et noms de colonnes à harmoniser | Fait le 19/12 : 7 paramètres et valeurs des 10 cultures identiques au référentiel DATA 1 ; statut harmonisé sur `verifie` ; migration `06` exécutée sur AlwaysData (olivier remis à `NULL`, contrainte changée, `verifiee` refusé : erreur 4025) ; 6 contrôles à 0 ligne. Relu par Amina DJAYJI (DATA 1) le 19/12, PR #4 | Contribution DATA 1, §8 et DATA 3, tableau des dimensions ; `DATA/tests/controle_dim_culture.sql` |
| 24/11 | Marie-Chrislaine ETAMANDO (DATA 3) | Schéma MariaDB recréé sur AlwaysData (5 dimensions et table de faits, grain par horizon, `id_session`) et rempli : 16 communes, 10 cultures, 2 horizons, 3 modèles | Fait | `DATA/sql/03_schema_mariadb.sql` (branche `data3-integration`) |
| 24/11 | Marie-Chrislaine ETAMANDO (DATA 3) | Tests des contraintes sur AlwaysData : doublon INSEE refusé, clé étrangère refusée, deux sessions avec la même simulation acceptées, effacement d'une session sans toucher l'autre | Fait | Captures dans le dossier de preuves de J2 |
| 25/11 | Marie-Chrislaine ETAMANDO (DATA 3) | Note de décisions : grain, RGPD (`id_session`), horizons 1990-2019 et 2020-2049 | Fait | `Docs/Conception/DECISIONS-DATA3.md` (branche `data3-integration`) |
| 25/11 | Marie-Chrislaine ETAMANDO (DATA 3) | Journal d'usage de l'IA individuel déposé et mis à jour | Fait | `Docs/Journal-IA/JOURNAL-IA-Marie.md` (branche `data3-integration`) |
| 25/11 | Marie-Chrislaine ETAMANDO (DATA 3) | Document de conception J2 réécrit (version 1.1 du 25/11, remplace la 0.1 périmée) : modèle, RGPD, requêtes, contrat | Fait | `Docs/Conception/J2-conception-DATA3.md` |
| 25/11 | Marie-Chrislaine ETAMANDO (DATA 3) avec toute l'équipe | Numéro de version, date et tag du contrat d'interface (ajouter `id_session` et les deux horizons) : v1.1.0 rédigée le 25/11 par Abdou, **en attente de relecture** par un membre de chaque pôle | Fait le 20/12 : 1.1.0 relue côté DATA par Marie (17/12) et côté DEV par Abdou (20/12) ; 1.2.0 mergée sur `dev` (PR #6, qui inclut la #5) | `Docs/Conception/CONTRAT-INTERFACE.md` |
| 15/10 | Abdou | Jalon 2, première version : schéma en étoile (SQLite), requêtes, module de calcul des indicateurs, client API, tests, contrat d'interface v1.0.0 | Fait, remplacé le 25/11 (lignes ci-dessous) | `Docs/Conception/` |
| 17/10 | Abdou | Maquettes Figma complétées : un graphique par indicateur, bandeau « données incomplètes », trois verdicts, « Modifier ma recherche » | Fait, à valider à 5 | `Docs/Maquettes/` |
| 25/11 | Abdou | Code aligné sur le schéma MariaDB de Marie : connexion par `.env`, calcul à la demande par session (`simulation.php`), purge à 30 jours, requêtes Q1 à Q6 filtrées par session, `MODELE-DONNEES.md` 2.0, `CONCEPTION-DEV.md` 1.1, contrat v1.1.0 | Fait | `scripts/`, `DATA/requetes_etoile.sql`, `Docs/Conception/` |
| 25/11 | Abdou | Tests : calcul 23 OK, client API 16 OK, simulation 17 OK, base MariaDB de test sur AlwaysData 24 OK (`test_bdd.php`) | Fait | `sh scripts/run_tests.sh`, capture |
| 25/11 | Abdou | Corrections du retour J1/J2 : dossier `Data/` regroupé dans `DATA/` (casse), `.env` retiré du suivi Git, tag `jalon-2` refait sur `dev`, `J2.zip` et doublon du contrat supprimés, script SQLite retiré | Fait | historique de `dev` |
| 25/11 | Abdelwadoud ALLOUNE (DEV) | Contribution J2 DEV : à compléter par Abdelwadoud (relecture de l'architecture et du client API) | À compléter | |
| 25/11 | Amina DJAYJI (DATA 1) | Remplir `Ref_Source_Seuil` (vide aujourd'hui) : valeur avec mention ARVALIS ou IFV « à vérifier », sans mention « non sourcé », aucune source inventée par l'IA ; fournir son journal IA individuel | Table remplie le 01/12 ; journal IA individuel : à vérifier | `DATA/sql/03_schema_mariadb.sql`, `Docs/Journal-IA/` |
| 25/11 | Aicha DABO (DATA 2) | Confirmer le seuil de gel strict (`<`), écrire la règle d'attribution du verdict, vérifier l'évapotranspiration de l'API contre Hargreaves avant d'afficher le bilan hydrique | À faire | `CONTRAT-INTERFACE.md` §2 |
| 25/11 | Équipe | Retester `EC_Earth3P_HR` sur les 16 communes ; tester `CMCC_CM2_VHR4` ; chiffrer le quota du calcul à la demande ; valider la durée de purge | À faire | `MODELE-DONNEES.md` §5 |
| 01/12 | Abdou (DEV-A, serveur) | Calcul à la demande de bout en bout sur AlwaysData : flux A (API), B (calcul), C (écriture) ; simulation réelle Reims + Vigne : référence 16,7 et horizon 2050 11,3 jours de gel, 30 années valides, 0 jour manquant. Contrôle indépendant (awk sur la série 2020-2049) : 11,3 | Fait | Capture phpMyAdmin et sortie awk |
| 01/12 | Abdou (DEV-A) | Raccordement du serveur aux vues de DEV-B : `pont_vues.php` (forme des données), erreurs 400/404/503, route d'effacement (POST + CSRF), `.env` cherché aussi dans `~/` (tests, simulation, purge) | Fait | `scripts/lib/pont_vues.php`, `App/public/index.php`, `LISEZ-MOI-RACCORDEMENT.md` |
| 01/12 | Abdou (DEV-A) | Déploiement : racine du site sur `App/public`, `.env` déplacé dans `~/` (réponse 403 sur `/.env`), pages Reims + Vigne et un cas au seuil non sourcé affichés avec les données réelles | Fait | Captures de la page de résultat |
| 01/12 | Abdou | Tests sur le serveur : calcul 23 OK, client API 16 OK, simulation 17 OK, pont vues 16 OK, base MariaDB de test 24 OK | Fait | `sh scripts/run_tests.sh` |
| 01/12 | Abdelwadoud ALLOUNE (DEV-B, interface) | Écrans accueil, sélection commune × culture, résultat (jours de gel, période de référence, horizon 2050, seuil et statut), états d'erreur, page Méthode, avec données fictives puis raccordés à la base | Fait | `App/vues/`, `App/public/` (branche `sprint1-interface`) |
| 01/12 | Amina DJAYJI (DATA 1) | Sourçage des seuils du MVP : 4 lignes dans `Ref_Source_Seuil` (blé `t_base_c`, maïs `t_base_c` et `gdd_maturite_cj`, vigne `seuil_gel_c`) avec source précise, URL, date de consultation et limites de la valeur ; statut `a_verifier` | Fait | `DATA/sql/04_data1_ref_source_seuil.sql`, `Docs/Analyse/DATA1_sources_MVP.md` |
| 01/12 | Abdou | Doublons de sourçage retirés : les 4 lignes provisoires d'Abdou (sans URL) supprimées, script d'Amina gardé comme seul script de sourçage | Fait | table `Ref_Source_Seuil` |
| 01/12 | Abdou | Fusion de `sprint1-serveur` dans `dev` et tag `sprint1` | Fait, vérifier que le tag pointe sur `dev` | tag `sprint1` |
| 01/12 | Abdou | Tâche planifiée quotidienne de `purger.php` sur AlwaysData (purge à 30 jours) | Fait le 20/12 (tâche planifiée tous les jours à 3 h) | `scripts/purger.php` |
| 01/12 | Abdelwadoud ALLOUNE (DEV-B) | Bouton « Effacer mes données » sur la page de résultat (la route serveur existe, le formulaire est fourni dans `LISEZ-MOI-RACCORDEMENT.md`) | Fait au sprint 2 (formulaire POST avec jeton CSRF) | |
| 01/12 | Marie-Chrislaine ETAMANDO (DATA 3) | Pull Requests #2 et #3 : #2 (suivi et journal d'équipe) et #3 (schéma MariaDB et note de décisions DATA 3). Leur contenu est arrivé sur `dev` par le merge de `sprint1-serveur` du 01/12 (`DATA/sql/03_schema_mariadb.sql`, `Docs/Conception/DECISIONS-DATA3.md`, `J2-conception-DATA3.md`, `SUIVI.md`) ; le journal IA de Marie est déposé dans son dépôt individuel | Fait le 17/12 : les deux PR sont fermées sans merge, car remplacées | GitHub, PR #2 et #3 |
| 01/12 | Aicha DABO (DATA 2) | Confirmer le plafond à 30 °C des degrés-jours du maïs (convention ARVALIS base 6-30 °C, non appliqué dans `indicateurs.php`) | À faire | `Docs/Analyse/DATA1_sources_MVP.md` |
| 17/12 | Marie-Chrislaine ETAMANDO (DATA 3) | Contrat d'interface 1.2.0 proposé (plafond en colonne, verdict et motifs, flux D multi-modèles) ; requête Q7 (fourchette entre modèles, verdict le plus prudent) ; Q1 à Q5 filtrées par `id_session` ; script `05_t_plafond_c.sql` ; testés sur une base MariaDB locale avec un jeu d'essai | Fait ; relu par Abdou (DEV) le 20/12 : script `05` rejouable, Q7 et filtre de session validés ; contrat corrigé le 20/12 pour ne décrire que le code présent (verdict non implémenté sur `dev`, plafond sans effet sur le calcul). PR #5 incluse dans la #6 | `Docs/Conception/CONTRAT-INTERFACE.md`, `DATA/requetes_etoile.sql`, `DATA/sql/05_t_plafond_c.sql` |
| 17/12 | Marie-Chrislaine ETAMANDO (DATA 3) | Exécuter `05_t_plafond_c.sql` et les périodes de DATA 1 sur AlwaysData après le merge | Fait le 20/12 : colonne créée, maïs = 30, source ARVALIS ajoutée ; périodes du maïs et de la vigne enregistrées ; 6 contrôles à 0 ligne | Commentaire de la PR #6 |
| 19/12 | Amina DJAYJI (DATA 1 | Proposition de périodes culturales pour le maïs et la vigne. Période du blé reportée en raison d'une adaptation nécessaire du calcul.| Fait | DATA/sql/DATA1_periodes_cultures.sql |
| 20/12 | Abdou (DEV-A) | Sprint 2, serveur : calcul sur plusieurs modèles (moyenne, fourchette, détail par modèle), verdict justifié, messages d'erreur de l'API par cas, validation des paramètres, limite de 12 calculs par heure et par visiteur, en-têtes de sécurité, espace d'administration (mot de passe hashé, verrouillage 15 min, CSRF), 7 suites de tests (162 tests) | Fait | `scripts/lib/verdict.php`, `securite.php`, `App/vues/admin/` |
| 20/12 | Abdou | `EC_Earth3P_HR` et `CMCC_CM2_VHR4` testés sur Reims + Vigne : 30 années valides, 0 jour manquant ; les deux passés à `valide` | Fait pour Reims ; les 16 communes restent à tester | `Dim_Modele` |
| 20/12 | Abdelwadoud ALLOUNE (DEV-B) | Interface du sprint 2 : fourchette et détail par modèle, verdict et justification, graphiques en SVG avec tableau équivalent, lien d'évitement, bouton d'effacement ; fusionnée par la PR #9 | Fait ; à retoucher : une décimale dans le détail par modèle, accord au singulier | `App/vues/` |
| 20/12 | Abdou | Fusion dans `dev` (PR #9 puis `sprint2-serveur`), tests relancés sur AlwaysData : 7 suites OK, dont `test_bdd` 24 OK ; mot de passe administrateur et purge quotidienne en place | Fait | `sh scripts/run_tests.sh` |
| 20/12 | Marie-Chrislaine ETAMANDO (DATA 3) | PR #6 et #8 : contrat 1.2.0 corrigé après relecture DEV (ne décrit que le code présent sur `dev`), suivi et modèle de données à jour | Fait | `Docs/Conception/CONTRAT-INTERFACE.md` |
| 20/12 | Abdou | Fiche de revue du sprint 2, README mis à jour, bilan du plan de continuité | Fait | `Docs/REVUE-SPRINT-2.md`, `README.md` |
| 20/12 | Aicha DABO (DATA 2) | Règle du verdict (`evaluer_verdict`, `REGLE-VERDICT.md`), plafond du maïs dans `indicateurs.php`, vérification de l'ET0 | Non déposé sur `dev` à la date du rendu | |

## Décisions
| Date | Décision | Pourquoi |
|---|---|---|
| 10/10 | Horizons d'environ 30 ans, jusqu'en 2049 | L'API s'arrête au 01/01/2050 |
| 10/10 | MVP : blé tendre d'hiver, maïs grain et vigne de cuve (choix de travail) | Ce sont les cultures qui ont déjà une mention de source |
| 13/10 | Stack : PHP avec PDO, SQLite en local | Déploiement simple sur AlwaysData, clé API cachée au navigateur. **Remplacée le 25/11 : MariaDB** |
| 13/10 | Température moyenne = (Tmax + Tmin) / 2, comparaisons strictes, jours manquants ignorés | Calcul unique pour tous les indicateurs |
| 20/11 | Grain de `Fact_Indicateur` : une ligne par session, commune, culture, horizon et modèle (et non par année) | Formule de l'énoncé ; 30 lignes par horizon compliqueraient les calculs (décision de Marie, DATA 3) |
| 20/11 | `id_session` dans `Fact_Indicateur` et dans sa clé `UNIQUE` (option A) | Calcul à la demande : chaque visiteur a son espace, et le droit à l'effacement se fait par `DELETE … WHERE id_session = ?` (décision de Marie, DATA 3) |
| 20/11 | Horizons : référence 1990-2019 et horizon_2050 2020-2049 | Norme climatique de 30 ans ; l'API s'arrête au 01/01/2050 ; deux périodes de même longueur sans chevauchement (décision de Marie, DATA 3) |
| 21/11 | Calcul à la demande | Choix de l'équipe ; rend cohérent `id_session` dans `Fact_Indicateur` |
| 25/11 | Une seule base : MariaDB (AlwaysData). Le script SQLite (`creation_bdd.sql`) est abandonné et supprimé du dépôt | Une chose écrite doit être une chose exécutée ; le schéma MariaDB a été exécuté le 24/11. Retenu par Marie et Abdou, relecture des autres dans la PR |
| 25/11 | Conservation des lignes : 30 jours, puis purge | Proposition de DATA 3, **à valider par l'équipe** |
| 25/11 | Seuil de gel : jour de gel si `t_min` < seuil (strict) ; stress si `t_max` > seuil (strict) | Choix de travail écrit dans le contrat v1.1.0, **à confirmer par DATA 2** |
| 01/12 | Les pages sont dans `App/public` (vues de DEV-B) ; le dossier provisoire `public/` est abandonné. DEV-A fournit les données par `pont_vues.php` | Un seul jeu de vues ; le serveur s'adapte aux vues et ne les modifie pas |
| 01/12 | Le statut des seuils reste `a_verifier` tant que l'équipe ne les a pas validés ; la page affiche « à vérifier » ou « non sourcé » avec la source | Vérification documentaire d'Amina faite, validation métier de l'équipe pas encore faite |
| 01/12 | Le `.env` vit dans `~/` (hors du dossier du site) ; les scripts et les pages le cherchent dans le dépôt puis dans `~/` | La clé et les mots de passe ne doivent jamais être dans le dossier servi ni dans Git |
| 17/12 | Plafond des degrés-jours stocké dans `Dim_Culture.t_plafond_gdd_c` (`NULL` = sans plafond), pas codé en dur | Un seuil agronomique est une donnée sourcée du référentiel ; le calcul reste générique pour toutes les cultures (décision de Marie, DATA 3) |
| 17/12 | Plusieurs modèles : on affiche le verdict le plus prudent, avec la mention « les modèles divergent » et le détail par modèle ; `NULL` si un modèle n'a pas de verdict | Ne jamais annoncer « favorable » quand un modèle dit le contraire ou ne dit rien (décision de Marie, DATA 3) |
| 20/12 | Verdict affiché = le plus prudent des modèles ; « indicatif » tant qu'un seuil utilisé n'est pas « vérifié » ; un indicateur sans donnée n'entre pas dans le verdict | Applique la décision de DATA 3 du 17/12 ; la règle de `verdict.php` (DEV) sert en attendant la validation de DATA 2 |
| 20/12 | Le bilan hydrique reste dans le verdict (tolérance de 25 %) et on l'annonce comme limite, bien que l'ET0 ne soit pas vérifiée | Décision d'Abdou, faute de temps pour trancher à l'équipe ; l'alternative était d'exclure ce critère (verdict « à surveiller ») |

## Problèmes et risques
| Date | Problème | Action |
|---|---|---|
| 13/10 | Seuils agronomiques non sourcés | DATA 1 relève les valeurs avec source et date de consultation |
| 13/10 | Quota de l'API Open-Meteo (10 000 appels par jour et par adresse) | Cache côté serveur et clé de la promotion |
| 21/11 | Calcul à la demande avec des fenêtres de 30 ans : risque d'épuiser le quota gratuit d'Open-Meteo (10 000 appels pondérés par jour et par adresse) | Chiffrer avec DEV le coût d'une consultation ; cache côté serveur |
| 24/11 | Notre script `Data/creation_bdd.sql` est écrit pour SQLite, alors que la base AlwaysData est en MariaDB | Script MariaDB déposé par Marie (`DATA/sql/03_schema_mariadb.sql`) ; **Tranché le 25/11 : MariaDB seule**, script SQLite supprimé |
| 24/11 | Modèle `EC_Earth3P_HR` testé sur 1 commune et 1 année seulement ; `CMCC_CM2_VHR4` non testé | Retester sur les 16 communes avant de passer le statut à `valide` |
| 25/11 | Une clé API Open-Meteo avait été commitée (`.env`) dans le tag `jalon-2`, sur un dépôt public | Fichier retiré du suivi, historique local corrigé avant publication, tag supprimé puis refait. **L'enseignant doit révoquer l'ancienne clé et en fournir une nouvelle** ; la nouvelle ne va que dans `.env` (hors Git) |
| 25/11 | Dossiers `Data/` et `DATA/` côte à côte : les scripts plantaient sous Linux | Regroupés dans `DATA/` ; tests relancés sur AlwaysData |
| 25/11 | `Ref_Source_Seuil` est vide ; les seuils des cultures ne sont pas validés | DATA 1 remplit la table ; aucune valeur agronomique n'est fournie par l'IA |
| 25/11 | Le verdict (`favorable`, `a_surveiller`, `defavorable`) n'a pas de règle : la colonne reste vide | DATA 2 écrit la règle |
| 25/11 | `et0_fao_evapotranspiration_sum` de l'API semble plus élevée que la formule de Hargreaves utilisée pour le bilan hydrique | DATA 2 vérifie avant tout affichage du bilan hydrique |
| 01/12 | Des lignes de sourçage en double (provisoires d'Abdou et vraies d'Amina) : la page aurait affiché la première, sans URL | Lignes provisoires supprimées ; un seul script de sourçage dans le dépôt |
| 01/12 | Les scripts ne lisaient le `.env` qu'à la racine du dépôt : après son déplacement dans `~/`, `test_bdd` était ignoré (et `purger.php` aurait échoué) | `charger_env_auto()` dans `db.php`, utilisée par tous les scripts ; 5 suites de tests OK |
| 01/12 | Maïs : la convention ARVALIS plafonne la température à 30 °C pour les degrés-jours, notre calcul ne plafonne pas | Question posée à DATA 2 (hors périmètre de l'écran du sprint 1) |
| 01/12 | Vigne : le seuil de −2 °C dépend du stade et de l'humidité, mais il est appliqué toute l'année | Limite à écrire dans la page « Méthode » |
| 01/12 | Les vues arrondissent les jours de gel à l'entier (16,7 affiché 17), la base garde la décimale | À signaler à la revue ; décision d'affichage à prendre avec DEV-B |
| 01/12 | La clé API exposée en novembre n'est pas confirmée comme révoquée ; le mot de passe de la base est apparu dans une conversation | Demander la révocation à l'enseignant ; changer le mot de passe de la base AlwaysData |
| 01/12 | Le bouton d'effacement n'est pas dans l'interface : le droit à l'effacement n'est utilisable que côté serveur | Ajout par DEV-B au sprint suivant |
| 17/12 | Ligne Olivier de `Dim_Culture` modifiée directement sur AlwaysData, sans trace dans le dépôt ni décision d'équipe : `gdd_maturite_cj` passé de `NULL` à 1800 sans source (`Ref_Source_Seuil` vide pour l'olivier), statut `verifiee`, source « INRAE / IFV » (l'IFV travaille sur la vigne). Les 9 autres cultures sont conformes au script (contrôle du 17/12) | Résolu le 19/12 : personne n'a apporté de source ; DATA 1 confirme `NULL` pour l'olivier. Ligne remise à l'état du script (`gdd_maturite_cj` NULL, `non_renseignee`, source NULL) puis `CHECK` limité à `verifie` (`DATA/sql/06_migration_statut_olivier.sql`, exécuté sur AlwaysData). Contrôle ajouté : `DATA/tests/controle_dim_culture.sql` (0 ligne attendue) |
| 17/12 | Deux orthographes du statut « vérifié » : `verifiee` dans `Dim_Culture`, `verifie` dans `Ref_Source_Seuil` et `resultat.php` (`outils.php` accepte les deux pour compenser) | Harmonisé sur `verifie` dans `03_schema_mariadb.sql` et `MODELE-DONNEES.md` ; `ALTER` exécuté sur AlwaysData le 19/12 ; DEV-B peut retirer `verifiee` d'`outils.php` |
| 20/12 | Deux fonctions `fourchette()` (serveur et interface) : erreur fatale PHP si chargées ensemble | Repérée à la relecture croisée ; la fonction du serveur renommée `calculer_fourchette()` avant le déploiement |
| 20/12 | Les périodes de culture de DATA 1 limitent le gel à la saison : Reims + Vigne passe de 16,7 à 2,2 jours de gel (MRI) | Les chiffres du sprint 1 ne valent plus ; la fiche de revue du sprint 2 donne les nouveaux |
| 20/12 | Reims + Vigne est « Défavorable » à cause du seul bilan hydrique (−164 → −213 mm, soit −30 %), alors que l'ET0 n'est pas vérifiée | Verdict marqué « indicatif » ; à faire valider par DATA 2 |
| 20/12 | Le contrat 1.2.0 attend le choix entre deux implémentations du verdict (DATA 2 et DEV) ; celle de DATA 2 n'est pas sur `dev` | Si aucune décision, `verdict.php` (DEV) reste la règle ; contrat en 1.2.1 une fois le choix fait |
| 20/12 | Le plafond de 30 °C du maïs existe en base mais n'est appliqué par aucun calcul | À écrire dans les limites du rendu |
| 20/12 | Cartes, décalage des zones de culture à 2050 et courbes annuelles non réalisés (le serveur ne fournit que deux points par modèle) | Annoncé dans la fiche de revue ; priorités du sprint suivant |
| 20/12 | Journal d'IA d'Amina : absent au J3, à confirmer pour le sprint 2 | Chacun dépose son journal individuel avant l'échéance |
