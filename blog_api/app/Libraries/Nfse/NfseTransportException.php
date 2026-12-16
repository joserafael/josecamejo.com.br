<?php

namespace App\Libraries\Nfse;

class NfseTransportException extends NfseException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(string $message, int $httpStatus = 502, array $context = [], ?\Throwable $previous = null)
    {
        parent::__construct($message, $httpStatus, $context, $previous);
    }
}
