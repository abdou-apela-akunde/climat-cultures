<?php
// Ecran de résultat : jours de gel, période de référence et horizon 2050.
// Attend $donnees (forme du contrat DEV-A / DEV-B).
$commune = $donnees['commune'];
$culture = $donnees['culture'];
$ref = $donnees['periodes']['reference'];
$futur = $donnees['periodes']['horizon_2050'];
$seuil = $donnees['seuil'];

// Hauteur des barres du graphique, en pourcentage de la plus grande valeur
$max = max((float) ($ref['jours_gel'] ?? 0), (float) ($futur['jours_gel'] ?? 0), 1);
$barres = [
    ['periode' => $ref, 'nom' => 'Période de référence', 'classe' => 'barre-ref'],
    ['periode' => $futur, 'nom' => 'Horizon 2050', 'classe' => 'barre-futur'],
];

$lienModifier = 'index.php?page=selection&commune=' . urlencode($commune['code_insee'])
    . '&culture=' . urlencode($culture['nom']);
?>
<section class="conteneur">
    <div class="recap">
        <div>
            <p class="recap-lieu"><?= e($commune['nom']) ?> · <?= e($commune['departement']) ?></p>
            <p class="recap-detail"><?= e($culture['nom']) ?> · Horizon 2050</p>
        </div>
        <a class="lien" href="<?= e($lienModifier) ?>">Modifier</a>
    </div>

    <p class="surtitre"><?= fictif() ? 'Exemple fictif · ' : '' ?>Projection incertaine</p>
    <h1><?= e(phrase_synthese($donnees['difference_jours_gel'])) ?></h1>

    <?php if (($donnees['verdict'] ?? null) === null): ?>
        <p class="encart-info">Verdict non disponible : la règle d'attribution est en cours de définition.</p>
    <?php else: ?>
        <p class="encart-info"><?= e($donnees['verdict']) ?></p>
    <?php endif; ?>

    <?php include __DIR__ . '/partiels/bandeau_incomplet.php'; ?>

    <article class="carte">
        <h2>Jours de gel</h2>
        <p class="sous-titre">Jours de gel par an<?= fictif() ? ' · données fictives' : '' ?></p>

        <div class="graphique" aria-hidden="true">
            <?php foreach ($barres as $b): ?>
                <div class="graphique-colonne">
                    <?php if ($b['periode']['jours_gel'] === null): ?>
                        <span class="graphique-vide">non disponible</span>
                    <?php else: ?>
                        <span class="graphique-valeur"><?= nombre($b['periode']['jours_gel']) ?></span>
                        <span class="barre <?= $b['classe'] ?>" style="height: <?= round((float) $b['periode']['jours_gel'] / $max * 100) ?>%"></span>
                    <?php endif; ?>
                    <span class="graphique-nom"><?= $b['nom'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <table class="tableau">
            <caption class="visuellement-cache">Jours de gel par an, période de référence et horizon 2050</caption>
            <thead>
                <tr>
                    <th scope="col">Période</th>
                    <th scope="col" class="nombre">Jours de gel / an</th>
                    <th scope="col" class="nombre">Années retenues</th>
                    <th scope="col" class="nombre">Jours manquants</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ([$ref, $futur] as $p): ?>
                    <tr>
                        <th scope="row"><?= e($p['libelle']) ?></th>
                        <td class="nombre<?= $p['jours_gel'] === null ? ' absent' : '' ?>"><?= nombre($p['jours_gel']) ?></td>
                        <td class="nombre<?= $p['nb_annees_valides'] === null ? ' absent' : '' ?>"><?= nombre($p['nb_annees_valides']) ?></td>
                        <td class="nombre<?= $p['nb_jours_manquants'] === null ? ' absent' : '' ?>"><?= nombre($p['nb_jours_manquants']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p class="note">
            <?= fictif() ? 'Exemple fictif : ' : '' ?><?= nombre($ref['jours_gel']) ?> jours de gel par an sur la période de référence,
            <?= nombre($futur['jours_gel']) ?> à l'horizon 2050.
            Un jour de gel est un jour où la température minimale passe sous le seuil de la culture.
        </p>

        <div class="seuil">
            <p class="seuil-titre">Seuil de gel utilisé</p>
            <p class="seuil-valeur">
                <?php if ($seuil['valeur'] === null): ?>
                    non disponible
                <?php else: ?>
                    <?= nombre($seuil['valeur'], 1) ?> <?= e($seuil['unite']) ?>
                <?php endif; ?>
                <span class="<?= classe_statut($seuil['statut']) ?>"><?= e(libelle_statut($seuil['statut'])) ?></span>
            </p>
            <p class="seuil-source">Source : <?= $seuil['source'] ? e($seuil['source']) : 'non disponible' ?></p>
            <?php if (libelle_statut($seuil['statut']) !== 'vérifié'): ?>
                <p class="seuil-avertissement">Ce seuil n'est pas encore validé par une source : le résultat reste indicatif.</p>
            <?php endif; ?>
        </div>
    </article>

    <p class="note">Les valeurs portent sur le carreau du modèle climatique qui contient la commune, pas sur la commune elle-même.</p>

    <p class="encart-alerte">Les modèles climatiques se trompent sur les chiffres exacts : seule la tendance est utilisable.</p>

    <p><a class="lien" href="index.php?page=methode">Méthode &amp; sources</a></p>
</section>
