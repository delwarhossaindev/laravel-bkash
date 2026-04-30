<?php

namespace Delwarhossaindev\Bkash\Exceptions;

use Exception;

class BkashException extends Exception
{
    protected array $response;

    public function __construct(string $message = '', array $response = [], int $code = 0)
    {
        $this->response = $response;
        parent::__construct($message, $code);
    }

    public function getResponse(): array
    {
        return $this->response;
    }
}
