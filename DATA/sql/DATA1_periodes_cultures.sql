-- DATA 1 : périodes culturales indicatives
-- Le blé reste en attente d'une adaptation du calcul.

UPDATE Dim_Culture
SET periode_debut_mmjj = '04-01',
    periode_fin_mmjj = '11-01'
WHERE nom = 'Maïs grain';

UPDATE Dim_Culture
SET periode_debut_mmjj = '03-01',
    periode_fin_mmjj = '11-30'
WHERE nom = 'Vigne (raisin de cuve)';

-- Vérification
SELECT nom, periode_debut_mmjj, periode_fin_mmjj, statut_source
FROM Dim_Culture
WHERE nom IN ('Blé tendre d''hiver', 'Maïs grain', 'Vigne (raisin de cuve)')
ORDER BY nom;
