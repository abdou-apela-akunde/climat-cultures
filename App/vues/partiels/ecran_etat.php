<?php
// Modèle commun aux écrans d'état (chargement, aucune donnée, service indisponible, paramètres invalides).
// Chaque écran remplit $etat puis inclut ce fichier :
//   etiquette, classe, icone (svg), titre, texte, conseil (facultatif),
//   bouton = [texte, lien, plein ou contour] et lien_retour = [texte, lien] (facultatif).
// $message (facultatif) remplace le texte par défaut.
// $donnees est facultatif : s'il existe, on rappelle la recherche (commune · culture · horizon).

$rappel = null;
if (!empty($donnees['commune']['nom']) && !empty($donnees['culture']['nom'])) {
    $rappel = $donnees['commune']['nom'] . ' · ' . $donnees['culture']['nom'] . ' · Horizon 2050';
}
?>
<section class="etat etat-<?= htmlspecialchars($etat['classe']) ?>">
    <p class="etat-etiquette"><?= htmlspecialchars($etat['etiquette']) ?></p>

    <div class="etat-icone"><?= $etat['icone'] ?></div>

    <h1 class="etat-titre"><?= htmlspecialchars($etat['titre']) ?></h1>

    <?php if ($rappel !== null) { ?>
        <p class="etat-rappel"><?= htmlspecialchars($rappel) ?></p>
    <?php } ?>

    <p><?= htmlspecialchars(!empty($message) ? $message : $etat['texte']) ?></p>

    <?php if (!empty($etat['conseil'])) { ?>
        <p class="etat-conseil"><?= htmlspecialchars($etat['conseil']) ?></p>
    <?php } ?>

    <a class="bouton etat-bouton-<?= htmlspecialchars($etat['bouton'][2]) ?>" href="<?= htmlspecialchars($etat['bouton'][1]) ?>">
        <?= htmlspecialchars($etat['bouton'][0]) ?>
        <?php if ($etat['bouton'][2] === 'contour') { ?>
            <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        <?php } else { ?>
            <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        <?php } ?>
    </a>

    <?php if (!empty($etat['lien_retour'])) { ?>
        <p>
            <a class="lien etat-lien" href="<?= htmlspecialchars($etat['lien_retour'][1]) ?>">
                <?= htmlspecialchars($etat['lien_retour'][0]) ?>
                <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
            </a>
        </p>
    <?php } ?>

    <p class="etat-note">
        <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        Projections incertaines, pas des prédictions.<?= (defined('DONNEES_FICTIVES') && DONNEES_FICTIVES) ? ' Démonstration fictive.' : '' ?>
    </p>
</section>
