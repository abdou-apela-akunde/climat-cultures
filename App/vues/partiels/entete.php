<?php
// En-tête commun : attend $titre, et $page pour marquer le lien actif
$page = $page ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Climix') ?> · Climix</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/etats.css">
</head>
<body>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>
<header class="entete">
    <div class="entete-contenu">
        <a class="logo" href="index.php">
            <span class="logo-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 20h10"/><path d="M12 20v-9"/><path d="M12 11c0-3 2-5 5-5 0 3-2 5-5 5z"/><path d="M12 13c0-2.5-1.8-4-4-4 0 2.5 1.8 4 4 4z"/></svg>
            </span>
            Climix
        </a>
        <nav class="nav" aria-label="Navigation principale">
            <a class="lien<?= in_array($page, ['selection', 'resultat'], true) ? ' actif' : '' ?>" href="index.php?page=selection">
                Explorer
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6-7-12a7 7 0 0 1 14 0c0 6-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>
            </a>
            <a class="lien<?= $page === 'methode' ? ' actif' : '' ?>" href="index.php?page=methode">
                Méthode &amp; sources
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H2z"/><path d="M22 5h-7a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h8z"/></svg>
            </a>
        </nav>
    </div>
</header>
<main id="contenu" class="principal" tabindex="-1">
