<?php
// Pied de page commun à toutes les pages.
// Ferme le <main> ouvert dans entete.php.
// La mention « valeurs fictives » ne s'affiche que tant que les données fictives sont branchées.
// Le bouton « Effacer mes données » envoie le jeton csrf fourni par le serveur ($csrf ou la session).
?>
</main>

<footer class="pied">
    <div class="pied-contenu">
        <p>Données climatiques : <a href="https://open-meteo.com" rel="noopener">Open-Meteo</a> (CC BY 4.0)</p>
        <?php if (defined('DONNEES_FICTIVES') && DONNEES_FICTIVES) { ?>
            <p class="pied-discret">Démonstration : toutes les valeurs présentées sont fictives.</p>
        <?php } ?>
        <p class="pied-discret">Aucune donnée personnelle n'est demandée.</p>
        <form class="pied-effacer" method="post" action="index.php?page=effacer">
            <input type="hidden" name="csrf" value="<?= e($csrf ?? ($_SESSION['csrf'] ?? '')) ?>">
            <button class="bouton-discret" type="submit">Effacer mes données</button>
        </form>
    </div>
</footer>
</body>
</html>
