<?php
// Écran « Service indisponible » : l'API ne répond pas ou le quota est dépassé.

// Le bouton Réessayer relance la même recherche
$reessayer = 'index.php?page=resultat';
if (!empty($donnees['commune']['code_insee']) && !empty($donnees['culture']['nom'])) {
    $reessayer .= '&' . http_build_query([
        'commune' => $donnees['commune']['code_insee'],
        'culture' => $donnees['culture']['nom'],
    ]);
}

$etat = [
    'classe'      => 'alerte',
    'etiquette'   => 'Service indisponible',
    'icone'       => '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 18h10a4 4 0 0 0 .6-8A6 6 0 0 0 6.2 9.5 4.3 4.3 0 0 0 7 18z"/><path d="M3 3l18 18"/></svg>',
    'titre'       => 'Le service fait une pause',
    'texte'       => 'Le service climatique est temporairement indisponible ou a reçu trop de demandes.',
    'conseil'     => 'Réessayez dans quelques minutes',
    'bouton'      => ['Réessayer', $reessayer, 'plein'],
    'lien_retour' => ['Retour à la sélection', 'index.php?page=selection'],
];

include __DIR__ . '/../partiels/ecran_etat.php';
