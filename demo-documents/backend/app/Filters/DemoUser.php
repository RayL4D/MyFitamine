<?php

namespace App\Filters;

use App\Libraries\CurrentUser;
use App\Libraries\DocumentService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Faux login de la démo : le front envoie l'id du profil choisi dans l'en-tête X-Demo-User.
 */
class DemoUser implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id   = (int) $request->getHeaderLine('X-Demo-User');
        $user = DocumentService::chargerUser($id);

        if ($user === null) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['messages' => ['error' => 'Choisis un profil']]);
        }

        CurrentUser::set($user);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
