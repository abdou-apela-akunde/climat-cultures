-- DATA 1 — Fenêtres calendaires indicatives pour permettre le calcul du verdict
-- Format attendu par le code : MM-JJ (CHAR(5)).
-- Enveloppes indicatives, pas des dates universelles par variété, commune ou année.
-- Conserver les statuts de source à 'a_verifier' : ces périodes sont des conventions
-- de modélisation fondées sur des calendriers culturaux, pas des seuils vérifiés.
-- Sources : Académie d'Agriculture + ARVALIS (blé) ; ARVALIS (maïs) ;
-- DRAAF Nouvelle-Aquitaine / BSV + Comité Champagne (vigne).
-- À exécuter uniquement après validation collective et après fusion du script dans dev.

UPDATE Dim_Culture
SET periode_debut_mmjj = CASE nom
    WHEN 'Blé tendre d''hiver' THEN '09-25'
    WHEN 'Maïs grain' THEN '04-01'
    WHEN 'Vigne (raisin de cuve)' THEN '03-01'
    ELSE periode_debut_mmjj
END,
periode_fin_mmjj = CASE nom
    WHEN 'Blé tendre d''hiver' THEN '08-15'
    WHEN 'Maïs grain' THEN '11-01'
    WHEN 'Vigne (raisin de cuve)' THEN '11-30'
    ELSE periode_fin_mmjj
END
WHERE nom IN ('Blé tendre d''hiver', 'Maïs grain', 'Vigne (raisin de cuve)');

-- Vérification : 3 lignes attendues.
SELECT nom, periode_debut_mmjj, periode_fin_mmjj, statut_source
FROM Dim_Culture
WHERE nom IN ('Blé tendre d''hiver', 'Maïs grain', 'Vigne (raisin de cuve)')
ORDER BY nom;
