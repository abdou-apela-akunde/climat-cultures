<?php
// Graphique en barres horizontales, dessiné en SVG (sans bibliothèque).
// Attend $graphique = ['titre' => texte, 'lignes' => [['nom', 'moyenne', 'fourchette'], ...]].
// La barre montre la moyenne des modèles, le trait fin la fourchette (min à max).
// Le graphique est caché aux lecteurs d'écran : le tableau voisin donne les mêmes valeurs.

// Bornes de l'échelle : on part toujours de 0, les valeurs peuvent être négatives
$bas = 0;
$haut = 0;
foreach ($graphique['lignes'] as $l) {
    foreach ([$l['moyenne'], $l['fourchette']['min'] ?? null, $l['fourchette']['max'] ?? null] as $v) {
        if ($v !== null) {
            $bas = min($bas, (float) $v);
            $haut = max($haut, (float) $v);
        }
    }
}
if ($haut - $bas == 0) {
    $haut = 1;
}

// Zone de tracé : de x = 130 à x = 390 dans un dessin de 600 de large
$x = fn($v) => round(130 + ((float) $v - $bas) / ($haut - $bas) * 260, 1);
$zero = $x(0);
$hauteur = 20 + count($graphique['lignes']) * 44;
?>
<figure class="graphique">
    <svg viewBox="0 0 600 <?= $hauteur ?>" aria-hidden="true" focusable="false">
        <line class="graphique-axe" x1="<?= $zero ?>" y1="4" x2="<?= $zero ?>" y2="<?= $hauteur - 4 ?>"/>
        <?php foreach ($graphique['lignes'] as $i => $l): ?>
            <?php $y = 14 + $i * 44; ?>
            <text class="graphique-nom" x="0" y="<?= $y + 19 ?>"><?= e($l['nom']) ?></text>
            <?php if ($l['moyenne'] === null): ?>
                <text class="graphique-vide" x="<?= $zero + 6 ?>" y="<?= $y + 19 ?>">non disponible</text>
            <?php else: ?>
                <?php $xv = $x($l['moyenne']); ?>
                <rect class="graphique-barre graphique-barre-<?= $i === 0 ? 'ref' : 'futur' ?>"
                      x="<?= min($zero, $xv) ?>" y="<?= $y + 4 ?>" width="<?= max(abs($xv - $zero), 2) ?>" height="22"/>
                <?php if (is_array($l['fourchette']) && $l['fourchette']['min'] !== null && $l['fourchette']['max'] !== null): ?>
                    <?php $x1 = $x($l['fourchette']['min']); $x2 = $x($l['fourchette']['max']); ?>
                    <line class="graphique-fourchette" x1="<?= $x1 ?>" y1="<?= $y + 15 ?>" x2="<?= $x2 ?>" y2="<?= $y + 15 ?>"/>
                    <line class="graphique-fourchette" x1="<?= $x1 ?>" y1="<?= $y + 7 ?>" x2="<?= $x1 ?>" y2="<?= $y + 23 ?>"/>
                    <line class="graphique-fourchette" x1="<?= $x2 ?>" y1="<?= $y + 7 ?>" x2="<?= $x2 ?>" y2="<?= $y + 23 ?>"/>
                <?php endif; ?>
                <text class="graphique-valeur" x="402" y="<?= $y + 19 ?>"><?= nombre($l['moyenne']) ?> (<?= fourchette($l['fourchette']) ?>)</text>
            <?php endif; ?>
        <?php endforeach; ?>
    </svg>
    <figcaption class="note"><?= e($graphique['titre']) ?> : barre = moyenne des modèles, trait = fourchette des modèles.</figcaption>
</figure>
