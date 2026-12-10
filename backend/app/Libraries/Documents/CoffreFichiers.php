<?php

namespace App\Libraries\Documents;

/**
 * Stockage des fichiers déposés (EX-DOC-03) : chaque fichier est chiffré
 * (Encryption de CodeIgniter, clé « encryption.key » du .env) et rangé sous un nom aléatoire
 * dans writable/uploads/documents, hors du dossier public.
 */
class CoffreFichiers
{
    public function dossier(): string
    {
        $dossier = WRITEPATH . 'uploads/documents/';
        is_dir($dossier) || mkdir($dossier, 0775, true);

        return $dossier;
    }

    /** Chiffre le contenu et l'enregistre. Renvoie le nom du fichier chiffré. */
    public function ranger(string $contenu): string
    {
        $nom = bin2hex(random_bytes(16)) . '.enc';
        file_put_contents($this->dossier() . $nom, service('encrypter')->encrypt($contenu));

        return $nom;
    }

    /** Contenu déchiffré d'un fichier rangé */
    public function lire(string $nom): string
    {
        return service('encrypter')->decrypt((string) file_get_contents($this->dossier() . $nom));
    }

    /** Supprime les fichiers chiffrés (utilisé par le seeder de démo) */
    public function vider(): void
    {
        array_map('unlink', glob($this->dossier() . '*.enc') ?: []);
    }
}
