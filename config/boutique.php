<?php

return [

    'devise' => 'FCFA',

    // Frais de livraison fixes appliqués à chaque commande (0 = livraison offerte)
    'frais_livraison' => (int) env('BOUTIQUE_FRAIS_LIVRAISON', 0),

    // Types de produits proposés (clé => libellé)
    'types' => [
        'casquette' => 'Casquettes',
        'tshirt'    => 'T-shirts',
        'sac'       => 'Sacs',
        'porte_cle' => 'Porte-clés',
    ],

    'statuts' => [
        'en_attente' => 'En attente de paiement',
        'payee'      => 'Payée',
        'expediee'   => 'Expédiée',
        'livree'     => 'Livrée',
        'annulee'    => 'Annulée',
        'echouee'    => 'Paiement échoué',
    ],

    'fedapay' => [
        'secret_key'     => env('FEDAPAY_SECRET_KEY'),
        'environment'    => env('FEDAPAY_ENV', 'sandbox'),   // sandbox | live
        'webhook_secret' => env('FEDAPAY_WEBHOOK_SECRET'),
    ],
];
