<?php

namespace App\Libraries\Sondages;

use JsonSerializable;

/** Une erreur renvoyée par les sondages (pas d'exception : on renvoie une liste d'erreurs) */
class Erreur implements JsonSerializable
{
    public function __construct(
        private TypeErreur $type,
        private ContexteErreur $contexte,
        private string $detail
    ) {
    }

    public function jsonSerialize(): array
    {
        return ['type' => $this->type->value, 'contexte' => $this->contexte->value, 'detail' => $this->detail];
    }
}
