<?php
// Ecran de sélection : une commune, une culture, un bouton.
// Attend $communes, $cultures, et les choix déjà faits ($communeChoisie, $cultureChoisie).
?>
<section class="conteneur etroit">
    <p><a class="lien" href="index.php">← Retour à l'accueil</a></p>

    <p class="surtitre">Votre recherche</p>
    <h1>Explorez votre commune</h1>
    <p class="intro">Choisissez une commune et une culture pour comparer la période de référence et l'horizon 2050.</p>

    <form class="formulaire" method="get" action="index.php">
        <input type="hidden" name="page" value="resultat">

        <label for="commune">Commune</label>
        <select id="commune" name="commune" required>
            <option value="">Choisir une commune</option>
            <?php foreach ($communes as $c): ?>
                <option value="<?= e($c['code_insee']) ?>"<?= $c['code_insee'] === $communeChoisie ? ' selected' : '' ?>>
                    <?= e($c['nom']) ?> (<?= e($c['departement']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="culture">Culture</label>
        <select id="culture" name="culture" required>
            <option value="">Choisir une culture</option>
            <?php foreach ($cultures as $c): ?>
                <option value="<?= e($c['nom']) ?>"<?= $c['nom'] === $cultureChoisie ? ' selected' : '' ?>>
                    <?= e($c['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <p class="encart-info">
            Il s'agit de projections incertaines, pas de prédictions.
            <?php if (fictif()): ?>Les résultats de cette démonstration sont fictifs.<?php endif; ?>
        </p>

        <button class="bouton bouton-large" type="submit">
            Voir l'évolution
            <span aria-hidden="true">→</span>
        </button>
    </form>
</section>
