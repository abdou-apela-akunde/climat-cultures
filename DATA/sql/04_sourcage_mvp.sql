-- Sourçage minimal pour le MVP (sprint 1). À VALIDER par Amina (DATA 1) avant de passer un statut à « verifie ».
-- Règle de l'équipe : on n'inscrit que ce que le référentiel DATA 1 mentionne ; aucune source n'est inventée.
--   - valeur avec mention ARVALIS ou IFV dans le référentiel : statut « a_verifier » (référence exacte, URL et date à retrouver) ;
--   - valeur sans mention : AUCUNE ligne ici. L'application affiche alors « non sourcé ».
-- Relançable : INSERT IGNORE + clé unique (culture, paramètre, source).
INSERT IGNORE INTO Ref_Source_Seuil (id_culture, parametre, valeur_retenue, unite, source_primaire, url, date_consultation, niveau_confiance, statut)
SELECT id_culture, 'seuil_gel_c', seuil_gel_c, '°C',
       'IFV / INRAE (mention dans le référentiel DATA 1 ; référence exacte à retrouver)', NULL, NULL, NULL, 'a_verifier'
FROM Dim_Culture WHERE nom = 'Vigne (raisin de cuve)';

INSERT IGNORE INTO Ref_Source_Seuil (id_culture, parametre, valeur_retenue, unite, source_primaire, url, date_consultation, niveau_confiance, statut)
SELECT id_culture, 't_base_c', t_base_c, '°C',
       'ARVALIS (mention dans le référentiel DATA 1 ; référence exacte à retrouver)', NULL, NULL, NULL, 'a_verifier'
FROM Dim_Culture WHERE nom IN ('Blé tendre d''hiver', 'Maïs grain');

INSERT IGNORE INTO Ref_Source_Seuil (id_culture, parametre, valeur_retenue, unite, source_primaire, url, date_consultation, niveau_confiance, statut)
SELECT id_culture, 'gdd_maturite_cj', gdd_maturite_cj, '°C·jour',
       'ARVALIS (mention dans le référentiel DATA 1 ; référence exacte à retrouver)', NULL, NULL, NULL, 'a_verifier'
FROM Dim_Culture WHERE nom = 'Maïs grain';

SELECT c.nom, r.parametre, r.valeur_retenue, r.statut FROM Ref_Source_Seuil r JOIN Dim_Culture c USING (id_culture) ORDER BY c.nom, r.parametre;
