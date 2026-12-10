<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// API REST : chaque partie ajoute ses routes dans ce groupe, sous un commentaire « // <Partie> »
$routes->group('api', static function ($routes) {
    // Messagerie
    $routes->get('adherents/(:num)/conversations', 'Api\Messagerie::conversations/$1');
    $routes->get('conversations/(:num)/messages', 'Api\Messagerie::messages/$1');
    $routes->post('conversations/(:num)/messages', 'Api\Messagerie::publier/$1');
    $routes->post('messages/(:num)/supprimer', 'Api\Messagerie::supprimer/$1');
    $routes->get('push/cle-publique', 'Api\Messagerie::clePublique');
    $routes->post('adherents/(:num)/abonnements-push', 'Api\Messagerie::abonner/$1');
    $routes->post('conversations/(:num)/notifications', 'Api\Messagerie::notifications/$1');
    $routes->post('conversations/(:num)/lu', 'Api\Messagerie::lu/$1');

    // Vote
    $routes->get('votes', 'Api\Vote::index');
    $routes->get('votes/parametres', 'Api\Vote::parametres');
    $routes->put('votes/parametres', 'Api\Vote::modifierParametres');
    $routes->get('votes/adherents-demo', 'Api\Vote::adherentsDemo');
    $routes->get('votes/mes-groupes', 'Api\Vote::mesGroupes');
    $routes->get('votes/apercu-votants', 'Api\Vote::apercuVotants');
    $routes->post('votes', 'Api\Vote::creer');
    $routes->post('votes/(:num)/bulletins', 'Api\Vote::voter/$1');

    // Sondages
    $routes->get('conversations/(:num)/sondages', 'Api\Sondages::liste/$1');
    $routes->post('conversations/(:num)/sondages', 'Api\Sondages::creer/$1');
    $routes->post('sondages/(:num)/reponses', 'Api\Sondages::repondre/$1');

    // Paiements
    $routes->get('cotisations', 'Api\Paiements::cotisations');
    $routes->get('adherents/(:num)/paiements', 'Api\Paiements::historique/$1');
    $routes->get('paiements/export', 'Api\Paiements::exporter');
    $routes->post('paiements/import', 'Api\Paiements::importer');
    $routes->post('paiements', 'Api\Paiements::creer');
    $routes->put('paiements/(:num)', 'Api\Paiements::modifier/$1');
    $routes->delete('paiements/(:num)', 'Api\Paiements::supprimer/$1');

    // Agenda
    $routes->get('evenements', 'Api\Agenda::index');
    $routes->get('agenda/groupes', 'Api\Agenda::groupes');
    $routes->post('evenements', 'Api\Agenda::creer');
    $routes->put('evenements/(:num)', 'Api\Agenda::modifier/$1');
    $routes->patch('evenements/(:num)/annuler', 'Api\Agenda::annuler/$1');

    // PropositionPartagee
    $routes->post('proposition/etat/(:num)', 'Api\PropositionPartagee::changer_etat/$1');
    $routes->get('proposition/(:num)', 'Api\PropositionPartagee::lire/$1');
    $routes->get('proposition/droits/(:num)/(:num)', 'Api\PropositionPartagee::droits/$1/$2');
    $routes->get('proposition/yjs/(:num)', 'Api\PropositionPartagee::yjs/$1');
    $routes->post('proposition/sauvegarde/(:num)', 'Api\PropositionPartagee::sauvegarde/$1');

});
