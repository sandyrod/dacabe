<?php

namespace App\Exceptions;

use RuntimeException;

class GeminiRateLimitException extends RuntimeException
{
    private ?int $retryAfterSeconds;

    public function __construct(?int $retryAfterSeconds)
    {
        $this->retryAfterSeconds = $retryAfterSeconds;

        parent::__construct('Gemini alcanzó un límite de solicitudes o cuota.', 429);
    }

    public function retryAfterSeconds(): ?int
    {
        return $this->retryAfterSeconds;
    }
}
