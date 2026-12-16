<?php

namespace App\Libraries\Nfse;

class NfseConfigException extends NfseException
{
    /**
     * @param list<string> $missingVars
     */
    public function __construct(string $message, array $missingVars = [])
    {
        parent::__construct($message, 422, ['missing_env' => $missingVars]);
    }
}
