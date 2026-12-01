<?php
// Écran « Paramètres invalides » : commune ou culture absente ou inconnue.
// On ne rappelle pas la recherche, puisqu'elle n'est pas valable.

$donnees = null;

$etat = [
    'classe'    => 'alerte',
    'etiquette' => 'Paramètres invalides',
    'icone'     => '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 2 2 3-3M3 15l2 2 3-3M12 7h9M12 12h9M12 17h9"/></svg>',
    'titre'     => 'Vérifiez votre recherche',
    'texte'     => 'Certains choix sont manquants ou ne sont pas reconnus. Vérifiez la commune et la culture.',
    'bouton'    => ['Retour à la sélection', 'index.php?page=selection', 'plein'],
];

include __DIR__ . '/../partiels/ecran_etat.php';
