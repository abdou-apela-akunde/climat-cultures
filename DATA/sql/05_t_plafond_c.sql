-- ============================================================
-- 05 — Température plafond des degrés-jours (contrat d'interface 1.2.0)
-- SAÉ 3.01, équipe 7 — Marie-Chrislaine ETAMANDO (DATA 3), 17/12/2026
--
-- Décision DATA 3 (17/12) : le plafond est une DONNÉE du référentiel, pas une
-- constante du code. NULL = pas de plafond pour cette culture.
-- Seul le maïs grain en a un : convention ARVALIS « base 6–30 °C »
-- (déjà relevée par DATA 1 dans Docs/Analyse/DATA1_sources_MVP.md).
-- État au 20/12 : aucun calcul de dev n'applique encore cette colonne (effet nul sur les
-- résultats). Méthode proposée par DATA 2 : plafonner t_min et t_max avant la moyenne.
-- Plancher de 6 °C : à vérifier dans le document ARVALIS.
-- Nom de colonne : t_plafond_gdd_c (celui du code de DATA 2), le fichier garde son nom.
--
-- À exécuter une fois sur AlwaysData, après 03 et 04. Rejouable sans erreur.
-- ============================================================

ALTER TABLE Dim_Culture
  ADD COLUMN IF NOT EXISTS t_plafond_gdd_c DECIMAL(5,1) DEFAULT NULL AFTER t_base_c;

UPDATE Dim_Culture SET t_plafond_gdd_c = 30 WHERE nom = 'Maïs grain';

INSERT INTO Ref_Source_Seuil
    (id_culture, parametre, valeur_retenue, unite, source_primaire,
     url, date_consultation, niveau_confiance, statut)
SELECT c.id_culture, 't_plafond_gdd_c', 30.00, '°C',
       'ARVALIS — Définition des groupes de précocité maïs grain : degrés-jours calculés avec seuils 6–30 °C',
       'https://www.arvalis.fr/file-download/download/public/257221',
       '2026-12-01', 'moyen', 'a_verifier'
FROM Dim_Culture c
WHERE c.nom = 'Maïs grain'
  AND NOT EXISTS (SELECT 1 FROM Ref_Source_Seuil r
                  WHERE r.id_culture = c.id_culture AND r.parametre = 't_plafond_gdd_c');

-- Contrôles (attendu : Maïs grain = 30, les 9 autres NULL ; 1 ligne de source)
-- SELECT nom, t_base_c, t_plafond_gdd_c FROM Dim_Culture ORDER BY id_culture;
-- SELECT parametre, valeur_retenue, statut FROM Ref_Source_Seuil WHERE parametre = 't_plafond_gdd_c';
