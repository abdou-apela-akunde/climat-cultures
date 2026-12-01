<?php
// Page « Méthode & sources » : texte court et fixe.
?>
<div class="conteneur etroit methode">
    <p><a class="lien" href="index.php?page=selection">← Retour à la recherche</a></p>

    <h1>Méthode &amp; sources</h1>

    <?php if (fictif()): ?>
        <p class="encart-info">Les valeurs montrées dans cette démonstration sont fictives.</p>
    <?php endif; ?>

    <h2>D'où viennent les données ?</h2>
    <p>Les données climatiques viennent d'Open-Meteo, qui fournit des projections issues de modèles climatiques.
       Les valeurs portent sur le carreau du modèle qui contient la commune, pas sur la commune elle-même.</p>

    <h2>Ce qu'on calcule</h2>
    <p>On compte en moyenne les jours de gel par an sur deux périodes de 30 ans :
       la période de référence (1990-2019) et l'horizon 2050 (2020-2049).
       Un jour de gel est un jour où la température minimale passe sous le seuil de la culture.</p>

    <h2>Les limites</h2>
    <p>C'est une projection, pas une prédiction : seule la tendance est utilisable, pas les chiffres exacts.
       Les seuils des cultures sont en cours de vérification, leur statut est affiché avec le résultat.</p>

    <h2>Source</h2>
    <p>Données climatiques : <a class="lien" href="https://open-meteo.com" rel="noopener">Open-Meteo</a>, licence CC BY 4.0.</p>
</div>
