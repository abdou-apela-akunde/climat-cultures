-- ============================================================
-- Requêtes en étoile — Fact_Indicateur joint aux 4 dimensions
-- Chaque requête répond à une question du produit (SAÉ 3.01).
-- Paramètres : :session (id_session du visiteur), :commune (code INSEE), :culture (nom), :modele (nom_modele)
-- RGPD : toute lecture des faits est filtrée par :session (calcul à la demande, une session = un visiteur).
-- Corrigé le 17/12 (DATA 3) : Q1 à Q5 n'étaient pas filtrées par session et Q2 pouvait
-- comparer l'horizon d'un visiteur à la référence d'un autre.
-- ============================================================

-- Q1. Fiche d'une commune pour une culture : aujourd'hui (référence) et 2050, côte à côte
SELECT t.horizon, t.libelle, f.gdd, f.jours_gel, f.jours_stress, f.bilan_hydrique,
       f.nb_annees_valides, f.nb_jours_manquants, f.verdict
FROM Fact_Indicateur f
JOIN Dim_Commune c ON c.id_commune = f.id_commune
JOIN Dim_Culture u ON u.id_culture = f.id_culture
JOIN Dim_Temps   t ON t.id_temps   = f.id_temps
JOIN Dim_Modele  m ON m.id_modele  = f.id_modele
WHERE f.id_session = :session AND c.code_insee = :commune AND u.nom = :culture AND m.nom_modele = :modele
ORDER BY t.annee_debut;

-- Q2. Évolution 2050 − référence pour chaque indicateur (un modèle donné)
SELECT c.nom AS commune, u.nom AS culture,
       h.gdd            - r.gdd            AS delta_gdd,
       h.jours_gel      - r.jours_gel      AS delta_jours_gel,
       h.jours_stress   - r.jours_stress   AS delta_jours_stress,
       h.bilan_hydrique - r.bilan_hydrique AS delta_bilan_hydrique
FROM Fact_Indicateur h
JOIN Dim_Temps  th ON th.id_temps = h.id_temps AND th.horizon = 'horizon_2050'
JOIN Fact_Indicateur r ON r.id_session = h.id_session
                      AND r.id_commune = h.id_commune AND r.id_culture = h.id_culture
                      AND r.id_modele  = h.id_modele
JOIN Dim_Temps  tr ON tr.id_temps = r.id_temps AND tr.horizon = 'reference'
JOIN Dim_Commune c ON c.id_commune = h.id_commune
JOIN Dim_Culture u ON u.id_culture = h.id_culture
JOIN Dim_Modele  m ON m.id_modele  = h.id_modele
WHERE h.id_session = :session AND m.nom_modele = :modele
ORDER BY c.nom, u.nom;

-- Q3. Classement des communes pour une culture à l'horizon 2050 (moins de jours de stress d'abord)
SELECT c.nom AS commune, c.departement, c.zone_climatique, f.jours_stress, f.jours_gel, f.gdd, f.bilan_hydrique
FROM Fact_Indicateur f
JOIN Dim_Commune c ON c.id_commune = f.id_commune
JOIN Dim_Culture u ON u.id_culture = f.id_culture
JOIN Dim_Temps   t ON t.id_temps   = f.id_temps
JOIN Dim_Modele  m ON m.id_modele  = f.id_modele
WHERE f.id_session = :session AND u.nom = :culture AND t.horizon = 'horizon_2050' AND m.nom_modele = :modele
ORDER BY f.jours_stress ASC, f.jours_gel ASC;

-- Q4. Incertitude, détail : chaque modèle validé pour une commune, une culture, l'horizon 2050
SELECT m.nom_modele, f.gdd, f.jours_gel, f.jours_stress, f.bilan_hydrique
FROM Fact_Indicateur f
JOIN Dim_Commune c ON c.id_commune = f.id_commune
JOIN Dim_Culture u ON u.id_culture = f.id_culture
JOIN Dim_Temps   t ON t.id_temps   = f.id_temps
JOIN Dim_Modele  m ON m.id_modele  = f.id_modele
WHERE f.id_session = :session AND c.code_insee = :commune AND u.nom = :culture AND t.horizon = 'horizon_2050'
  AND m.statut_test = 'valide'
ORDER BY m.nom_modele;

-- Q5. Cultures les plus adaptées dans une commune (verdict 'favorable' à l'horizon 2050)
SELECT u.nom AS culture, f.verdict, f.jours_gel, f.jours_stress, f.bilan_hydrique
FROM Fact_Indicateur f
JOIN Dim_Commune c ON c.id_commune = f.id_commune
JOIN Dim_Culture u ON u.id_culture = f.id_culture
JOIN Dim_Temps   t ON t.id_temps   = f.id_temps
JOIN Dim_Modele  m ON m.id_modele  = f.id_modele
WHERE f.id_session = :session AND c.code_insee = :commune AND t.horizon = 'horizon_2050' AND m.nom_modele = :modele
  AND f.verdict = 'favorable'
ORDER BY f.jours_stress ASC;

-- Q6. Contrôle qualité : couples jamais calculés (trous dans l'étoile), toutes sessions confondues.
--     Avec le calcul à la demande, des trous sont normaux : à lire comme « jamais demandé ».
SELECT c.nom AS commune, u.nom AS culture, m.nom_modele, t.horizon
FROM Dim_Commune c
CROSS JOIN Dim_Culture u CROSS JOIN Dim_Modele m CROSS JOIN Dim_Temps t
LEFT JOIN Fact_Indicateur f ON f.id_commune = c.id_commune AND f.id_culture = u.id_culture
                           AND f.id_modele  = m.id_modele   AND f.id_temps   = t.id_temps
WHERE f.id_indicateur IS NULL AND m.statut_test = 'valide';

-- Q7. Incertitude, synthèse (contrat 1.2.0, flux D) : pour une commune et une culture,
--     par horizon, la fourchette entre modèles validés et le verdict à afficher.
--     Règle (décision DATA 3, 17/12) : on affiche le verdict LE PLUS PRUDENT
--     (defavorable > a_surveiller > favorable). Si un modèle n'a pas de verdict,
--     verdict_affiche reste NULL : on n'annonce pas « favorable » sur un avis incomplet.
SELECT t.horizon, t.libelle,
       COUNT(*)                                   AS nb_modeles,
       MIN(f.gdd)            AS gdd_min,            MAX(f.gdd)            AS gdd_max,
       MAX(f.gdd)            - MIN(f.gdd)            AS gdd_ecart,
       MIN(f.jours_gel)      AS jours_gel_min,      MAX(f.jours_gel)      AS jours_gel_max,
       MAX(f.jours_gel)      - MIN(f.jours_gel)      AS jours_gel_ecart,
       MIN(f.jours_stress)   AS jours_stress_min,   MAX(f.jours_stress)   AS jours_stress_max,
       MAX(f.jours_stress)   - MIN(f.jours_stress)   AS jours_stress_ecart,
       MIN(f.bilan_hydrique) AS bilan_hydrique_min, MAX(f.bilan_hydrique) AS bilan_hydrique_max,
       MAX(f.bilan_hydrique) - MIN(f.bilan_hydrique) AS bilan_hydrique_ecart,
       SUM(f.verdict IS NULL)                     AS nb_verdicts_absents,
       CASE WHEN SUM(f.verdict IS NULL) > 0 THEN NULL
            ELSE ELT(MAX(FIELD(f.verdict, 'favorable', 'a_surveiller', 'defavorable')),
                     'favorable', 'a_surveiller', 'defavorable')
       END                                        AS verdict_affiche,
       (SUM(f.verdict IS NULL) = 0 AND COUNT(DISTINCT f.verdict) = 1) AS modeles_en_accord
FROM Fact_Indicateur f
JOIN Dim_Commune c ON c.id_commune = f.id_commune
JOIN Dim_Culture u ON u.id_culture = f.id_culture
JOIN Dim_Temps   t ON t.id_temps   = f.id_temps
JOIN Dim_Modele  m ON m.id_modele  = f.id_modele
WHERE f.id_session = :session AND c.code_insee = :commune AND u.nom = :culture
  AND m.statut_test = 'valide'
GROUP BY t.id_temps, t.horizon, t.libelle, t.annee_debut
ORDER BY t.annee_debut;
-- MIN, MAX et COUNT(DISTINCT) ignorent les NULL : un indicateur non calculable pour un
-- modèle n'élargit pas la fourchette (nb_modeles dit combien de modèles ont répondu).

-- RGPD : droit à l'effacement, toutes les données d'un visiteur
-- DELETE FROM Fact_Indicateur WHERE id_session = :session;
-- Durée de conservation : 30 jours (scripts/purger.php, à planifier chaque jour)
-- DELETE FROM Fact_Indicateur WHERE calcule_le < NOW() - INTERVAL 30 DAY;
