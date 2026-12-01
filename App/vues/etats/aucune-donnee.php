<?php
// Écran « Aucune donnée » : la recherche est valide mais aucun résultat n'existe.

$etat = [
    'classe'    => 'alerte',
    'etiquette' => 'Aucune donnée',
    'icone'     => '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="15" height="15" rx="2"/><path d="M3 10h15M8 3v4M13 3v4"/><circle cx="17" cy="17" r="3"/><path d="m21 21-1.8-1.8"/></svg>',
    'titre'     => 'Pas de données pour cet horizon',
    'texte'     => 'Nous n’avons pas de données pour l’horizon choisi dans cette commune.',
    'conseil'   => 'Vous pouvez revenir aux choix de votre recherche.',
    'bouton'    => ['Modifier ma recherche', 'index.php?page=selection', 'plein'],
];

include __DIR__ . '/../partiels/ecran_etat.php';
