<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// API REST : chaque partie ajoute ses routes dans ce groupe, sous un commentaire « // <Partie> »
$routes->group('api', static function ($routes) {
});
