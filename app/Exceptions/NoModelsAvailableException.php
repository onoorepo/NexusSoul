<?php

namespace App\Exceptions;

use Exception;

class NoModelsAvailableException extends Exception
{
    public function __construct(string $providerSlug, int $code = 0, ?Exception $previous = null)
    {
        parent::__construct("No models available for provider '{$providerSlug}'. Please check provider configuration and API key validity.", $code, $previous);
    }
}