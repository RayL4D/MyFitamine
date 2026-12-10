<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// ===== Module Documents (à coller à la fin de app/Config/Routes.php) =====

// Sans filtre : l'écran « Choisis un profil »
$routes->get('api/demo/profils', 'Api\Demo::profils');
$routes->post('api/demo/reinitialiser', 'Api\Demo::reinitialiser');


// Avec le filtre demouser : on sait qui fait la requête
$routes->group('api', ['filter' => 'demouser', 'namespace' => 'App\Controllers\Api'], static function ($routes) {
    // Documents
    $routes->get('documents', 'Documents::index');
    $routes->post('documents', 'Documents::create');
    $routes->get('documents/(:num)', 'Documents::show/$1');
    $routes->get('documents/(:num)/telecharger', 'Documents::telecharger/$1');
    $routes->post('documents/(:num)/versions', 'Documents::nouvelleVersion/$1');
    $routes->post('documents/(:num)/supprimer', 'Documents::supprimer/$1');
    $routes->get('sans-droit-image', 'Documents::sansDroitImage');

    // Demandes de suppression
    $routes->post('documents/(:num)/demandes', 'Demandes::create/$1');
    $routes->get('mes-demandes', 'Demandes::mesDemandes');

    // Bureau
    $routes->get('bureau/demandes', 'Bureau::demandes');
    $routes->post('bureau/demandes/(:num)/refuser', 'Bureau::refuser/$1');
    $routes->post('bureau/demandes/(:num)/supprimer', 'Bureau::supprimer/$1');
    $routes->post('bureau/demandes/(:num)/cloturer', 'Bureau::cloturer/$1');
    $routes->get('bureau/corbeille', 'Bureau::corbeille');
    $routes->post('bureau/documents/(:num)/restaurer', 'Bureau::restaurer/$1');
    $routes->get('bureau/journal', 'Bureau::journal');
});
