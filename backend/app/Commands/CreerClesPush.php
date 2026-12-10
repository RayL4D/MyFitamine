<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Minishlink\WebPush\VAPID;

/**
 * php spark push:cles
 * Génère une paire de clés VAPID pour les notifications push, à copier dans backend/.env.
 */
class CreerClesPush extends BaseCommand
{
    protected $group       = 'Messagerie';
    protected $name        = 'push:cles';
    protected $description = 'Génère les clés VAPID des notifications push (à copier dans le .env).';

    public function run(array $params)
    {
        $cles = VAPID::createVapidKeys();

        CLI::write('Copiez ces deux lignes dans backend/.env (gardez la clé privée secrète) :', 'yellow');
        CLI::newLine();
        CLI::write('VAPID_PUBLIC_KEY = ' . $cles['publicKey']);
        CLI::write('VAPID_PRIVATE_KEY = ' . $cles['privateKey']);
    }
}
