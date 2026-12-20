<?php
// Ecran de résultat : indicateurs sur la période de référence et l'horizon 2050,
// fourchette des modèles, verdict et détail par modèle.
// Attend $donnees (forme du contrat DEV-A / DEV-B). Les valeurs de periodes sont la moyenne des modèles.
$donnees = $donnees ?? $resultat;
$commune = $donnees['commune'];
$culture = $donnees['culture'];
$ref = $donnees['periodes']['reference'];
$futur = $donnees['periodes']['horizon_2050'];
$seuil = $donnees['seuils']['jours_gel'] ?? $donnees['seuil'];
$seuils = $donnees['seuils'] ?? [];
$fourchettes = $donnees['fourchette'] ?? [];
$modeles = $donnees['modeles'] ?? [];
$nbModeles = $donnees['nb_modeles'] ?? count($modeles);
$verdict = $donnees['verdict_detail'] ?? null;
$erreurs = $donnees['erreurs_modeles'] ?? [];
$indicateurs = liste_indicateurs();

// Fourchette d'un indicateur pour une période (reference, horizon_2050 ou difference)
$f = fn($ind, $per) => $fourchettes[$ind][$per] ?? null;

// Phrase sous le titre : « 8 à 11 jours de gel par an en 2050, selon 2 modèles »
$gelFutur = $f('jours_gel', 'horizon_2050');
$nGel = $gelFutur['n'] ?? $nbModeles;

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
    <p class="intro">
        <?php if ($gelFutur === null): ?>
            Jours de gel par an en 2050 : non disponible.
        <?php else: ?>
            <?= fourchette($gelFutur) ?> jours de gel par an en 2050, <?= selon_modeles($nGel) ?>.
        <?php endif; ?>
    </p>

    <?php if (!empty($erreurs)): ?>
        <div class="encart-alerte" role="status">
            <p><?= count($erreurs) === 1 ? "Un modèle n'a pas répondu :" : "Des modèles n'ont pas répondu :" ?></p>
            <ul>
                <?php foreach ($erreurs as $nom => $message): ?>
                    <li><?= e($nom) ?> : <?= e($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php include __DIR__ . '/partiels/bandeau_incomplet.php'; ?>

    <section class="carte" aria-labelledby="titre-verdict">
        <h2 id="titre-verdict">
            Verdict : <?= e($verdict['libelle'] ?? libelle_verdict($verdict['code'] ?? null)) ?>
            <?php if (!empty($verdict['indicatif'])): ?>
                <span class="etiquette etiquette-attention">indicatif</span>
            <?php endif; ?>
        </h2>
        <?php if (($verdict['accord_modeles'] ?? null) === false): ?>
            <p class="seuil-avertissement">Les modèles ne sont pas d'accord : le verdict change selon le modèle (voir le détail par modèle).</p>
        <?php endif; ?>
        <?php if (!empty($verdict['justification'])): ?>
            <ul class="liste">
                <?php foreach ($verdict['justification'] as $phrase): ?>
                    <li><?= e($phrase) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <article class="carte">
        <h2>Jours de gel</h2>
        <p class="sous-titre">Jours de gel par an, moyenne et fourchette des modèles<?= fictif() ? ' · données fictives' : '' ?></p>

        <?php
        $graphique = ['titre' => 'Jours de gel par an', 'lignes' => [
            ['nom' => 'Référence', 'moyenne' => $ref['jours_gel'], 'fourchette' => $f('jours_gel', 'reference')],
            ['nom' => 'Horizon 2050', 'moyenne' => $futur['jours_gel'], 'fourchette' => $f('jours_gel', 'horizon_2050')],
        ]];
        include __DIR__ . '/partiels/graphique.php';
        ?>

        <table class="tableau">
            <caption class="visuellement-cache">Jours de gel par an, période de référence et horizon 2050</caption>
            <thead>
                <tr>
                    <th scope="col">Période</th>
                    <th scope="col" class="nombre">Jours de gel / an</th>
                    <th scope="col" class="nombre">Fourchette des modèles</th>
                    <th scope="col" class="nombre">Années retenues</th>
                    <th scope="col" class="nombre">Jours manquants</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (['reference' => $ref, 'horizon_2050' => $futur] as $cle => $p): ?>
                    <tr>
                        <th scope="row"><?= e($p['libelle']) ?></th>
                        <td class="nombre<?= $p['jours_gel'] === null ? ' absent' : '' ?>"><?= nombre($p['jours_gel']) ?></td>
                        <td class="nombre<?= $f('jours_gel', $cle) === null ? ' absent' : '' ?>"><?= fourchette($f('jours_gel', $cle)) ?></td>
                        <td class="nombre<?= $p['nb_annees_valides'] === null ? ' absent' : '' ?>"><?= nombre($p['nb_annees_valides']) ?></td>
                        <td class="nombre<?= $p['nb_jours_manquants'] === null ? ' absent' : '' ?>"><?= nombre($p['nb_jours_manquants']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p class="note">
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

    <article class="carte">
        <h2>Autres indicateurs</h2>
        <p class="sous-titre">Moyenne des modèles, fourchette entre parenthèses<?= fictif() ? ' · données fictives' : '' ?></p>

        <table class="tableau">
            <caption class="visuellement-cache">Degrés-jours, jours de forte chaleur et bilan hydrique, période de référence et horizon 2050</caption>
            <thead>
                <tr>
                    <th scope="col">Indicateur</th>
                    <th scope="col" class="nombre">Référence</th>
                    <th scope="col" class="nombre">Horizon 2050</th>
                    <th scope="col" class="nombre">Écart</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (['gdd', 'jours_stress', 'bilan_hydrique'] as $ind): ?>
                    <tr>
                        <th scope="row"><?= e($indicateurs[$ind]['nom']) ?> <span class="note">(<?= e($indicateurs[$ind]['unite']) ?>)</span></th>
                        <?php foreach (['reference' => $ref, 'horizon_2050' => $futur] as $cle => $p): ?>
                            <td class="nombre<?= ($p[$ind] ?? null) === null ? ' absent' : '' ?>">
                                <?= nombre($p[$ind] ?? null) ?>
                                <?php if (($p[$ind] ?? null) !== null): ?>
                                    <span class="fourchette">(<?= fourchette($f($ind, $cle)) ?>)</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="nombre<?= $f($ind, 'difference') === null ? ' absent' : '' ?>">
                            <?= ecart($ref[$ind] ?? null, $futur[$ind] ?? null) ?>
                            <?php if ($f($ind, 'difference') !== null): ?>
                                <span class="fourchette">(<?= fourchette($f($ind, 'difference')) ?>)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php foreach (['gdd', 'jours_stress', 'bilan_hydrique'] as $ind): ?>
            <h3><?= e($indicateurs[$ind]['nom']) ?> (<?= e($indicateurs[$ind]['unite']) ?>)</h3>
            <?php
            $graphique = ['titre' => $indicateurs[$ind]['nom'], 'lignes' => [
                ['nom' => 'Référence', 'moyenne' => $ref[$ind] ?? null, 'fourchette' => $f($ind, 'reference')],
                ['nom' => 'Horizon 2050', 'moyenne' => $futur[$ind] ?? null, 'fourchette' => $f($ind, 'horizon_2050')],
            ]];
            include __DIR__ . '/partiels/graphique.php';
            ?>
        <?php endforeach; ?>

        <ul class="note">
            <?php foreach (['gdd' => 'Température de base des degrés-jours', 'jours_stress' => 'Seuil de forte chaleur'] as $ind => $texte): ?>
                <?php $s = $seuils[$ind] ?? null; ?>
                <li>
                    <?= $texte ?> :
                    <?= ($s['valeur'] ?? null) === null ? 'non disponible' : nombre($s['valeur'], 1) . ' ' . e($s['unite']) ?>
                    (<?= e(libelle_statut($s['statut'] ?? null)) ?><?= !empty($s['source']) ? ', source : ' . e($s['source']) : '' ?>)
                </li>
            <?php endforeach; ?>
            <li>Bilan hydrique : pluie moins évaporation. Une valeur négative veut dire que la pluie ne suffit pas.</li>
        </ul>
    </article>

    <?php if (!empty($modeles)): ?>
        <article class="carte">
            <h2>Détail par modèle</h2>
            <p class="sous-titre">Chaque modèle climatique donne ses propres chiffres : c'est pour cela qu'on affiche une fourchette.</p>

            <?php foreach ($modeles as $m): ?>
                <h3><?= e($m['nom']) ?> · verdict : <?= e(libelle_verdict(is_array($m['verdict'] ?? null) ? ($m['verdict']['code'] ?? null) : ($m['verdict'] ?? null))) ?></h3>
                <table class="tableau">
                    <caption class="visuellement-cache">Indicateurs du modèle <?= e($m['nom']) ?></caption>
                    <thead>
                        <tr>
                            <th scope="col">Indicateur</th>
                            <th scope="col" class="nombre">Référence</th>
                            <th scope="col" class="nombre">Horizon 2050</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($indicateurs as $ind => $info): ?>
                            <?php
                            $a = $m['periodes']['reference'][$ind] ?? null;
                            $b = $m['periodes']['horizon_2050'][$ind] ?? null;
                            ?>
                            <tr>
                                <th scope="row"><?= e($info['nom']) ?> <span class="note">(<?= e($info['unite']) ?>)</span></th>
                                <td class="nombre<?= $a === null ? ' absent' : '' ?>"><?= nombre($a) ?></td>
                                <td class="nombre<?= $b === null ? ' absent' : '' ?>"><?= nombre($b) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        </article>
    <?php endif; ?>

    <p class="note">Les valeurs portent sur le carreau du modèle climatique qui contient la commune, pas sur la commune elle-même.</p>

    <p class="encart-alerte">Les modèles climatiques se trompent sur les chiffres exacts : seule la tendance est utilisable.</p>

    <p><a class="lien" href="index.php?page=methode">Méthode &amp; sources</a></p>
</section>
