# Sprint 1 (MVP), partie DATA : Marie ETAMANDO (DATA 3)

**Dimensions peuplées.** Les quatre dimensions (Dim_Commune, Dim_Culture, Dim_Temps, Dim_Modele) sont peuplées sur la base MariaDB d'AlwaysData : 16 communes, 10 cultures, 2 horizons (référence 1990–2019 et horizon 2050 sur 2020–2049) et les modèles climatiques testés.

**Données calculées.** La table de faits contient des lignes réelles, produites par le script `simuler.php` d'Abdou à partir de l'API Open-Meteo (session `08fa3bf7…`) : Reims, blé tendre d'hiver, modèle MRI_AGCM3_2_S. L'indicateur « jours de gel » vaut 9,6 jours/an sur la référence et 7,0 sur l'horizon 2050, sur 30 années valides chacun. Deux lignes de test (`SESSION_TEST_DATA`) ont été conservées dans la table, repérables par leur identifiant de session.

**Requête en étoile.** La requête (quatre jointures, filtrée sur la session) renvoie ces deux lignes, avec le seuil de gel de −4 °C lu dans Dim_Culture.

**Vérification à la main.** J'ai compté l'année 1990 à la main : 4 jours sous −4 °C (2, 3, 4 et 8 décembre). Le comptage des fichiers bruts complets a été fait par un script : 1990–2019 (10 957 jours, 0 manquant) donne 288 jours, soit 288 / 30 = 9,6 par an ; 2020–2049 (10 958 jours, 0 manquant, exporté par le script d'Abdou) donne 211 jours, soit 7,03 par an. Les deux moyennes correspondent aux valeurs stockées en base. La règle appliquée est « strictement inférieur au seuil » : 6 jours à exactement −4,0 °C sur 2020–2049 ne sont pas comptés. Abdou a refait le contrôle pour la vigne (seuil −2 °C, autre session) : 16,7 en référence et 11,3 à l'horizon 2050, confirmés par un comptage `awk` indépendant. Les deux cultures donnent des valeurs différentes sur les mêmes températures, parce que le seuil vient de la culture.

**Intégration.** La lecture en base par session (branche `sprint1-serveur`, Abdelwadoud) s'appuie sur la requête en étoile et sur le schéma que j'ai fournis. Le contrat v1.1.0 a été relu et validé par un membre de chaque pôle.

**Limites.** Le seuil de gel du blé (−4 °C) n'a pas de ligne dans la table de sourçage : l'application l'affichera « non sourcé ». Les seuils sourcés par Abdou (vigne, maïs) sont au statut « à vérifier », en attente de la validation d'Amina (DATA 1). La règle de verdict n'est pas définie (colonne laissée à NULL, jamais affichée). Je n'ai pas modifié la valeur de l'olivier (gdd 1800), faute de source.
