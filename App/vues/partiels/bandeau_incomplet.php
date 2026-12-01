<?php
// Bandeau « données incomplètes », à inclure dans resultat.php avant le tableau.
// Attend $donnees (tableau fourni par DEV-A).
// Rien n'est affiché si l'indicateur vaut false.

if (!empty($donnees['donnees_incompletes'])) {
    // Total des jours manquants sur les deux périodes, si on les connaît
    $manquants = null;
    foreach (['reference', 'horizon_2050'] as $cle) {
        $n = $donnees['periodes'][$cle]['nb_jours_manquants'] ?? null;
        if ($n !== null) {
            $manquants = ($manquants ?? 0) + $n;
        }
    }
?>
<div class="bandeau-incomplet" role="status">
    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3z"/><path d="M12 10v5M12 18h.01"/></svg>
    <p>
        Données incomplètes :
        <?php if ($manquants !== null) { ?>
            <?= (int) $manquants ?> jour<?= $manquants > 1 ? 's' : '' ?> sans mesure ont été ignorés dans le calcul.
        <?php } else { ?>
            certains jours sans mesure ont été ignorés dans le calcul.
        <?php } ?>
        Les résultats restent utilisables, mais moins précis.
    </p>
</div>
<?php
}
