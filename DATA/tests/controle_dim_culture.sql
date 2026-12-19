-- ============================================================
-- Contrôle de conformité de Dim_Culture (SAÉ 3.01, équipe 7, DATA 3)
-- Compare la table de la base AlwaysData aux valeurs insérées par
-- DATA/sql/03_schema_mariadb.sql (référentiel DATA 1).
--
-- Résultat attendu : 0 ligne.
-- Toute ligne renvoyée = culture modifiée hors script (ou ajoutée / renommée).
--
-- Créé le 17/12/2026 après la découverte d'une modification non tracée
-- de la ligne Olivier (gdd_maturite_cj = 1800 sans source, statut 'verifiee').
--
-- <=> : égalité qui accepte NULL (NULL <=> NULL est vrai, NULL = NULL ne l'est pas).
-- Si une valeur est un jour modifiée volontairement et sourcée, mettre à jour
-- le script 03, Ref_Source_Seuil ET ce contrôle dans la même Pull Request.
-- ============================================================

SELECT d.id_culture, d.nom,
       d.t_base_c, d.gdd_maturite_cj, d.seuil_gel_c, d.besoin_eau_mm,
       d.t_opt_min_c, d.t_opt_max_c, d.seuil_stress_thermique_c, d.statut_source
FROM Dim_Culture d
LEFT JOIN (
  SELECT 'Blé tendre d''hiver' nom, 0 tb, 2150 gdd, -4 gel, 500 eau, 15 omin, 22 omax, 30 st UNION ALL
  SELECT 'Orge d''hiver',          0, 1900, -5, 450, 12, 20, 30 UNION ALL
  SELECT 'Colza d''hiver',         5, 2200, -5, 450, 12, 22, 27 UNION ALL
  SELECT 'Maïs grain',             6, 1600,  0, 600, 20, 30, 35 UNION ALL
  SELECT 'Tournesol',              6, 1550, -1, 500, 20, 28, 34 UNION ALL
  SELECT 'Soja',                  10, 1500,  0, 550, 20, 30, 35 UNION ALL
  SELECT 'Betterave sucrière',     3, 2400, -4, 650, 18, 22, 30 UNION ALL
  SELECT 'Pomme de terre',         7, 1500, -2, 600, 15, 20, 28 UNION ALL
  SELECT 'Vigne (raisin de cuve)',10, 1300, -2, 400, 25, 30, 35 UNION ALL
  SELECT 'Olivier',               10, NULL, -8, 300, 25, 32, 40
) s ON s.nom = d.nom
WHERE s.nom IS NULL
   OR NOT (d.t_base_c <=> s.tb AND d.gdd_maturite_cj <=> s.gdd AND d.seuil_gel_c <=> s.gel
       AND d.besoin_eau_mm <=> s.eau AND d.t_opt_min_c <=> s.omin AND d.t_opt_max_c <=> s.omax
       AND d.seuil_stress_thermique_c <=> s.st);
-- Contrôle A : cultures du script absentes de la base (attendu : 0 ligne)
SELECT s.nom AS culture_manquante
FROM (
  SELECT 'Blé tendre d''hiver' nom UNION ALL SELECT 'Orge d''hiver' UNION ALL
  SELECT 'Colza d''hiver' UNION ALL SELECT 'Maïs grain' UNION ALL SELECT 'Tournesol' UNION ALL
  SELECT 'Soja' UNION ALL SELECT 'Betterave sucrière' UNION ALL SELECT 'Pomme de terre' UNION ALL
  SELECT 'Vigne (raisin de cuve)' UNION ALL SELECT 'Olivier'
) s
LEFT JOIN Dim_Culture d ON d.nom = s.nom
WHERE d.id_culture IS NULL;
-- Contrôle complémentaire : aucun statut hors liste (doit renvoyer 0 ligne
-- une fois le CHECK appliqué sur la base).
SELECT id_culture, nom, statut_source
FROM Dim_Culture
WHERE statut_source NOT IN ('non_renseignee','a_verifier','verifie');

-- Contrôle B : périodes incomplètes ou mal formées (attendu : 0 ligne)
SELECT id_culture, nom, periode_debut_mmjj, periode_fin_mmjj
FROM Dim_Culture
WHERE (periode_debut_mmjj IS NULL) <> (periode_fin_mmjj IS NULL)
   OR periode_debut_mmjj NOT REGEXP '^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$'
   OR periode_fin_mmjj   NOT REGEXP '^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$';

-- Contrôle C1 : statut hors liste dans Ref_Source_Seuil (attendu : 0 ligne)
SELECT id_culture, parametre, statut
FROM Ref_Source_Seuil
WHERE statut NOT IN ('a_verifier','verifie','valeur_absente','non_applicable');

-- Contrôle C2 : culture « verifie » sans aucune source vérifiée (attendu : 0 ligne)
SELECT d.id_culture, d.nom
FROM Dim_Culture d
WHERE d.statut_source = 'verifie'
  AND NOT EXISTS (SELECT 1 FROM Ref_Source_Seuil r
                  WHERE r.id_culture = d.id_culture AND r.statut = 'verifie');

-- 06 — Remise en état de l'olivier et statut harmonisé sur 'verifie' (PR #4)
-- Validé par Amina DJAYJI (DATA 1) le 19/12 : gdd_maturite_cj reste NULL faute de source.
-- À exécuter une fois sur AlwaysData, dans cet ordre.

UPDATE Dim_Culture
SET gdd_maturite_cj = NULL, statut_source = 'non_renseignee', source = NULL
WHERE nom = 'Olivier';

ALTER TABLE Dim_Culture DROP CONSTRAINT ck_culture_statut;
ALTER TABLE Dim_Culture ADD CONSTRAINT ck_culture_statut
  CHECK (statut_source IN ('non_renseignee','a_verifier','verifie'));

-- Test du refus (doit ÉCHOUER) :
-- UPDATE Dim_Culture SET statut_source = 'verifiee' WHERE nom = 'Blé tendre d''hiver';
-- Puis lancer DATA/tests/controle_dim_culture.sql : tous les contrôles à 0 ligne.
