<?php
// Page « Méthode & sources » : texte fixe, aucune donnée de la base.
// Chaque phrase doit pouvoir dire d'où vient l'information.
$demo = defined('DONNEES_FICTIVES') && DONNEES_FICTIVES;
?>
<div class="conteneur methode">

    <p>
        <a class="lien etat-lien" href="index.php?page=selection">
            Retour à la recherche
            <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        </a>
    </p>

    <p class="surtitre">Comprendre les résultats</p>
    <h1>Méthode &amp; sources</h1>
    <p class="methode-intro">D’où viennent les données, ce qu’elles nous disent et ce qu’elles ne peuvent pas dire.</p>

    <?php if ($demo) { ?>
    <div class="encart-info methode-encart">
        <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        <p>Toutes les valeurs montrées dans cette démonstration sont fictives. Elles servent à illustrer l’outil, pas à décider d’une culture.</p>
    </div>
    <?php } ?>

    <div class="methode-grille">

        <!-- Sommaire de la page -->
        <nav class="methode-sommaire" aria-label="Dans cette page">
            <p class="methode-sommaire-titre">Dans cette page</p>
            <ul>
                <li><a href="#donnees">Les données</a></li>
                <li><a href="#modeles">Les modèles</a></li>
                <li><a href="#incertitudes">Les incertitudes</a></li>
                <li><a href="#viabilite">La viabilité agricole</a></li>
                <li><a href="#sources">Les sources</a></li>
                <li><a href="#donnees-personnelles">Vos données</a></li>
            </ul>
        </nav>

        <div class="methode-texte">

            <section id="donnees">
                <h2>
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg>
                    D’où viennent les données ?
                </h2>
                <p>Open-Meteo met à disposition des données issues de modèles climatiques. Ces modèles permettent d’explorer l’évolution possible du climat d’un territoire.</p>
                <p>Les valeurs ne sont pas mesurées dans la commune elle-même : le modèle calcule le climat sur un carreau de plusieurs kilomètres de côté, et on prend le carreau qui contient la commune.</p>
                <p>On compare deux périodes de 30 ans : la période de référence (1990-2019) et l’horizon 2050 (2020-2049). Pour chaque période, on compte en moyenne les jours de gel par an, c’est-à-dire les jours où la température minimale passe sous le seuil de la culture.</p>
                <p class="methode-exemple">Exemple fictif : à Reims, on passe de 30 jours de gel par an sur la période de référence (1990-2019) à 18 à l’horizon 2050, soit environ 12 jours en moins.</p>
            </section>

            <section id="modeles">
                <h2>
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 19h9a4 4 0 0 0 .5-8A6 6 0 0 0 5 12a3.5 3.5 0 0 0 2 7z"/><path d="M12 3v2M19 5l-1.5 1.5M5 5l1.5 1.5"/></svg>
                    Un modèle climatique, c’est quoi ?
                </h2>
                <p>C’est une représentation du climat dans un ordinateur. Elle s’appuie sur les lois physiques et des observations pour explorer comment l’air, l’eau et les sols pourraient évoluer.</p>
                <p class="methode-exemple">Comme une carte simplifiée, elle aide à comprendre un ensemble sans décrire chaque détail avec exactitude.</p>
            </section>

            <section id="incertitudes">
                <h2>
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/></svg>
                    Une projection, pas une prédiction
                </h2>
                <p>Une projection décrit un avenir possible selon des hypothèses, notamment sur les émissions de gaz à effet de serre. Elle ne prédit pas le temps qu’il fera un jour précis en 2050.</p>
                <p>Open-Meteo ne propose qu’un seul scénario d’émissions, proche des plus pessimistes. Ce n’est donc pas un scénario « moyen » : les résultats montrent une évolution possible parmi les plus marquées.</p>
                <div class="encart-alerte">
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3z"/><path d="M12 10v5M12 18h.01"/></svg>
                    <p>Les modèles climatiques se trompent sur les chiffres exacts : seule la tendance est utilisable.</p>
                </div>
                <p>Les résultats varient selon les modèles et les hypothèses. La tendance indique le sens du changement, mais les chiffres exacts restent incertains.</p>
                <p>Quand des jours n’ont pas de mesure, ils sont ignorés et la page de résultat l’indique par un bandeau « données incomplètes ». Une valeur qu’on ne peut pas calculer s’affiche « non disponible », jamais 0.</p>
                <div class="methode-bientot">
                    <p class="methode-bientot-titre">Fourchette entre modèles · bientôt</p>
                    <p>Elle est prévue pour mieux montrer les écarts entre modèles. Elle n’est pas encore disponible.</p>
                </div>
            </section>

            <section id="viabilite">
                <h2>
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-9M12 12c0-4 3-6 7-6 0 4-3 6-7 6zM12 15c0-3-2.5-5-6-5 0 3 2.5 5 6 5zM7 21h10"/></svg>
                    Climat et viabilité : deux sujets différents
                </h2>
                <p>Les données climatiques décrivent le climat. Évaluer la viabilité d’une culture demande aussi de connaître l’eau disponible, le sol et les pratiques agricoles.</p>
                <p>Les seuils des cultures (par exemple la température de gel) viennent d’un référentiel fourni pour le projet, en cours de vérification. Leur statut et leur source sont affichés à côté du résultat : « vérifié », « à vérifier » ou « non sourcé ». Un seuil « non sourcé » est une valeur dont nous n’avons trouvé aucune source : elle est gardée mais signalée comme telle.</p>
                <p>Les jours de gel seuls ne permettent pas de conclure à la viabilité d’une culture. Ce n’est pas une recommandation agronomique.</p>
            </section>

            <section id="sources" class="carte methode-sources">
                <h2>Sources et droits d’utilisation</h2>
                <p class="methode-source-nom">Données climatiques : Open-Meteo (CC BY 4.0)</p>
                <p class="methode-exemple">La licence Creative Commons Attribution 4.0 autorise la réutilisation en citant la source.</p>
                <p>
                    <a class="lien" href="https://open-meteo.com/en/docs/climate-api" rel="noopener">Documentation climatique d’Open-Meteo ↗</a>
                </p>
                <p class="methode-exemple">Source : open-meteo.com</p>
            </section>

            <section id="donnees-personnelles">
                <h2>
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    Vos données personnelles
                </h2>
                <p>Le site ne demande ni compte, ni nom, ni adresse e-mail.</p>
                <p>Quand vous lancez une recherche, un identifiant de session est créé. Il sert seulement à enregistrer les résultats de vos calculs (commune, culture, jours de gel) et à les séparer de ceux des autres visiteurs.</p>
                <p>Ces résultats sont effacés automatiquement au bout de 30 jours. Ils ne sont ni vendus, ni transmis à un tiers. Les recherches envoyées à Open-Meteo ne contiennent que les coordonnées de la commune, jamais votre identifiant.</p>
                <p>Pour faire effacer vos résultats avant ce délai, ou pour toute question sur vos données, contactez l’équipe du projet (SAÉ 3.01, IUT Créteil-Vitry).</p>
            </section>

            <p>
                <a class="bouton etat-bouton-contour" href="index.php?page=selection">
                    Retour à la recherche
                    <svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                </a>
            </p>
        </div>
    </div>
</div>
