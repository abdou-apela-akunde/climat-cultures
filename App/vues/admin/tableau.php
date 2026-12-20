<?php
// Tableau de bord d'administration. Attend $stats (voir stats_admin()), $csrf, $purge (nombre de lignes purgées, facultatif).
?>
<section class="conteneur">
    <h1>Administration</h1>

    <?php if (isset($purge)): ?>
        <p class="encart-info" role="status"><?= e((string) $purge) ?> ligne(s) de plus de 30 jours supprimée(s).</p>
    <?php endif; ?>

    <article class="carte">
        <h2>Calculs enregistrés</h2>
        <table class="tableau">
            <caption class="visuellement-cache">Contenu de la table des indicateurs</caption>
            <tbody>
                <tr><th scope="row">Lignes</th><td class="nombre"><?= nombre($stats['lignes']) ?></td></tr>
                <tr><th scope="row">Sessions de visiteurs</th><td class="nombre"><?= nombre($stats['sessions']) ?></td></tr>
                <tr><th scope="row">Plus ancien calcul</th><td class="nombre"><?= $stats['plus_ancienne'] === null ? 'aucun' : e($stats['plus_ancienne']) ?></td></tr>
            </tbody>
        </table>
    </article>

    <article class="carte">
        <h2>Modèles climatiques</h2>
        <table class="tableau">
            <caption class="visuellement-cache">Modèles et nombre de lignes calculées</caption>
            <thead><tr><th scope="col">Modèle</th><th scope="col">Statut</th><th scope="col" class="nombre">Lignes</th></tr></thead>
            <tbody>
                <?php foreach ($stats['modeles'] as $m): ?>
                    <tr><th scope="row"><?= e($m['nom']) ?></th><td><?= e($m['statut']) ?></td><td class="nombre"><?= nombre($m['lignes']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>

    <form method="post" action="index.php?page=admin_purger">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="bouton" type="submit">Supprimer les calculs de plus de 30 jours</button>
    </form>

    <form method="post" action="index.php?page=deconnexion">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="lien" type="submit">Se déconnecter</button>
    </form>
</section>
