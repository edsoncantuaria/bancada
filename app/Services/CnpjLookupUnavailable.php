<?php

namespace App\Services;

use RuntimeException;

class CnpjLookupUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Não foi possível consultar o CNPJ no momento.');
    }
}
