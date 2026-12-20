<?php
// Connexion à l'espace d'administration. Attend $csrf, $erreur (facultatif).
?>
<section class="conteneur etroit">
    <h1>Administration</h1>
    <p class="intro">Espace réservé à l'équipe : suivi des calculs et purge des données.</p>

    <?php if (!empty($erreur)): ?>
        <p class="encart-alerte" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form class="formulaire" method="post" action="index.php?page=connexion">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <label for="identifiant">Identifiant</label>
        <input id="identifiant" name="identifiant" type="text" autocomplete="username" required maxlength="60">

        <label for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required maxlength="200">

        <button class="bouton bouton-large" type="submit">Se connecter</button>
    </form>
</section>
