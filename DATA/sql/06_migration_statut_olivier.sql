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
