<?php
// Pied de page commun à toutes les pages.
// Ferme le <main> ouvert dans entete.php.
// La mention « valeurs fictives » ne s'affiche que tant que les données fictives sont branchées.
?>
</main>

<footer class="pied">
    <div class="pied-contenu">
        <p>Données climatiques : <a href="https://open-meteo.com" rel="noopener">Open-Meteo</a> (CC BY 4.0)</p>
        <?php if (defined('DONNEES_FICTIVES') && DONNEES_FICTIVES) { ?>
            <p class="pied-discret">Démonstration : toutes les valeurs présentées sont fictives.</p>
        <?php } ?>
        <p class="pied-discret pied-rgpd">
            Données personnelles : aucun compte, aucun nom, aucune adresse.
            Un identifiant de session sert seulement à calculer vos résultats,
            qui sont effacés au bout de 30 jours.
            <a href="index.php?page=methode#donnees-personnelles">En savoir plus</a>
        </p>
    </div>
</footer>
</body>
</html>
