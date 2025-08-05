<?php

declare(strict_types=1);

namespace App\Exception;

class ValidationException extends \Exception
{
    public function __construct(
        public readonly array $violations,
        string $message = 'Validation failed'
    ) {
        parent::__construct($message, 400);
    }
}
