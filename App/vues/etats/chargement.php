<?php
// Écran de chargement, affiché pendant le premier calcul d'une commune.

$etat = [
    'classe'    => 'chargement',
    'etiquette' => 'Chargement',
    'icone'     => '<span class="etat-roue" aria-hidden="true"></span>',
    'titre'     => 'Nous préparons votre résultat',
    'texte'     => 'La première recherche pour une commune peut prendre quelques secondes.',
    'conseil'   => 'Recherche en cours. Merci de patienter.',
    'bouton'    => ['Retour à la sélection', 'index.php?page=selection', 'contour'],
];

include __DIR__ . '/../partiels/ecran_etat.php';
