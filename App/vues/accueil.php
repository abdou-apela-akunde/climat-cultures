<?php // Ecran d'accueil ?>
<section class="conteneur accueil">
    <div class="accueil-texte">
        <p class="accroche">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6-7-12a7 7 0 0 1 14 0c0 6-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>
            Le climat autour de votre commune
        </p>
        <h1>Quel climat, quelles cultures chez vous en 2050&nbsp;?</h1>
        <p class="intro">Explorez l'évolution du climat de votre commune et ce qu'elle pourrait changer pour vos cultures.</p>
        <a class="bouton" href="index.php?page=selection">
            Explorer ma commune
            <span aria-hidden="true">→</span>
        </a>
        <p><a class="lien" href="index.php?page=methode">Méthode &amp; sources</a></p>
    </div>

    <figure class="accueil-visuel">
        <!-- Emplacement de la photo de la maquette (image à ajouter dans public/img) -->
        <div class="visuel-champs" role="img" aria-label="Paysage de champs cultivés"></div>
        <figcaption>Comprendre les tendances, préparer l'avenir.</figcaption>
    </figure>
</section>

<div class="conteneur">
    <p class="encart-info">
        Des projections, pas des prédictions. Les chiffres restent incertains : regardez surtout la tendance.
        <?php if (fictif()): ?>Cette démonstration utilise des données fictives.<?php endif; ?>
    </p>
</div>
