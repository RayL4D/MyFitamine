<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// API de la messagerie
$routes->group('api', static function ($routes) {
    $routes->get('adherents/(:num)/conversations', 'Api\Messagerie::conversations/$1');
    $routes->get('conversations/(:num)/messages', 'Api\Messagerie::messages/$1');
    $routes->post('conversations/(:num)/messages', 'Api\Messagerie::publier/$1');
    $routes->post('messages/(:num)/supprimer', 'Api\Messagerie::supprimer/$1');
});
