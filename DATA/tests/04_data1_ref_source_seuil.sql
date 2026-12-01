INSERT INTO Ref_Source_Seuil
    (id_culture, parametre, valeur_retenue, unite, source_primaire,
     url, date_consultation, niveau_confiance, statut)
SELECT c.id_culture, v.parametre, v.valeur, v.unite, v.source,
       v.url, '2026-12-01', 'moyen', 'a_verifier'
FROM Dim_Culture c
JOIN (
    SELECT 'Blé tendre d''hiver' AS culture,
           't_base_c' AS parametre, 0.00 AS valeur, '°C' AS unite,
           'ARVALIS — BSV grandes cultures Lorraine, S16 2025, p. 4 : environ 150 °C base 0 entre épi 1 cm et 1er nœud' AS source,
           'https://www.arvalis.fr/sites/default/files/medias/pdf/2025-04/BSV10_GC_LOR_S16_2025.pdf' AS url
    UNION ALL
    SELECT 'Maïs grain', 't_base_c', 6.00, '°C',
           'ARVALIS — Définition des groupes de précocité maïs grain : degrés-jours calculés avec seuils 6–30 °C',
           'https://www.arvalis.fr/file-download/download/public/257221'
    UNION ALL
    SELECT 'Maïs grain', 'gdd_maturite_cj', 1600.00, '°C.j',
           'ARVALIS — Maïs épi : groupe très précoce G0, 1570 à 1620 °C.j du semis à 35 % humidité du grain (base 6–30 °C)',
           'https://www.arvalis.fr/file-download/download/public/259486'
    UNION ALL
    SELECT 'Vigne (raisin de cuve)', 'seuil_gel_c', -2.00, '°C',
           'IFV Occitanie — jeunes pousses sensibles à partir de -2 à -3 °C en forte humidité au printemps',
           'https://www.vignevin-occitanie.com/gel-et-degats-de-gel-sur-vigne/'
) v ON c.nom = v.culture
WHERE NOT EXISTS (
    SELECT 1 FROM Ref_Source_Seuil r
    WHERE r.id_culture = c.id_culture
      AND r.parametre = v.parametre
      AND r.source_primaire = v.source
);

-- Contrôle après exécution :
-- SELECT c.nom, r.parametre, r.valeur_retenue, r.unite,
--        r.source_primaire, r.url, r.date_consultation, r.statut
-- FROM Ref_Source_Seuil r
-- JOIN Dim_Culture c ON c.id_culture = r.id_culture
-- WHERE c.nom IN ('Blé tendre d''hiver','Maïs grain','Vigne (raisin de cuve)')
-- ORDER BY c.nom, r.parametre;

-- Limites d'interprétation :
-- * Blé : 0 °C est documenté pour le cumul entre épi 1 cm et 1er nœud ;
--   ce n'est pas une validation universelle de tous les usages du paramètre.
-- * Maïs : 1600 °C.j est un repère au sein de la plage G0 (1570–1620)
--   jusqu'à 35 % d'humidité du grain ; ce n'est pas une valeur universelle.
-- * Maïs : la convention ARVALIS est base 6 avec plafonnement à 30 °C.
--   Vérifier que l'algorithme applique bien ce plafond.
-- * Vigne : -2 °C est la borne haute de la plage de sensibilité (-2 à -3 °C)
--   des jeunes pousses en forte humidité au printemps ; le seuil dépend du stade
--   et de l'hygrométrie.
