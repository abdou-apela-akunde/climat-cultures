<?php
declare(strict_types=1);
/** Écrit des lignes du flux A (contrat v1.1.0) en CSV : code_insee,date,t_min,t_max,t_moy,precip,modele. Valeur absente = champ vide (jamais 0). */
function ecrire_csv_serie(array $lignes, $flux): int
{
    fputcsv($flux, ['code_insee', 'date', 't_min', 't_max', 't_moy', 'precip', 'modele'], ',', '"', '');
    foreach ($lignes as $l) {
        fputcsv($flux, [$l['code_insee'], $l['date'], $l['t_min'] ?? '', $l['t_max'] ?? '', $l['t_moy'] ?? '', $l['precip'] ?? '', $l['modele']], ',', '"', '');
    }
    return count($lignes);
}
