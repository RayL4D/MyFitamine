<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\DocumentService;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Base commune des contrôleurs de l'API Documents.
 */
abstract class BaseApi extends BaseController
{
    use ResponseTrait;

    protected $db;
    protected DocumentService $svc;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db  = db_connect();
        $this->svc = new DocumentService();
    }

    /** Données envoyées par le front : JSON ou formulaire */
    protected function donnees(): array
    {
        $json = json_decode((string) $this->request->getBody(), true);

        return is_array($json) ? $json : ($this->request->getPost() ?? []);
    }

    /** Erreur 400 avec un message lisible par le front */
    protected function erreur(string $message, int $code = 400)
    {
        return $this->fail($message, $code);
    }

    /** Premier message d'erreur de validation */
    protected function erreurValidation()
    {
        $erreurs = $this->validator->getErrors();

        return $this->fail(reset($erreurs), 400);
    }

    protected function maintenant(): string
    {
        return date('Y-m-d H:i:s');
    }
}
