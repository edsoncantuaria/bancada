<?php

namespace App\Services;

use RuntimeException;

class CnpjLookupUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The company registry is unavailable right now.');
    }
}
