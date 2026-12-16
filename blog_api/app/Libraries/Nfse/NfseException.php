<?php

namespace App\Libraries\Nfse;

use RuntimeException;

class NfseException extends RuntimeException
{
    protected int $httpStatus;

    /** @var array<string, mixed> */
    protected array $context;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(string $message, int $httpStatus = 422, array $context = [], ?\Throwable $previous = null)
    {
        parent::__construct($message, $httpStatus, $previous);
        $this->httpStatus = $httpStatus;
        $this->context    = $context;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }
}
