<?php

declare(strict_types=1);

namespace App\Exception;

class CountryNotFoundException extends \Exception
{
    public function __construct(string $uuid)
    {
        parent::__construct("Country with UUID '{$uuid}' not found", 404);
    }
}
