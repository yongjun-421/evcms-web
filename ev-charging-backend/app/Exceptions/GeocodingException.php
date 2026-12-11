<?php

namespace App\Exceptions;

use Exception;

/**
 * Exception thrown when geocoding fails
 */
class GeocodingException extends Exception
{
    /**
     * Create a new geocoding exception
     *
     * @param string $message
     * @param int $code
     * @param \Throwable|null $previous
     */
    public function __construct(string $message = "Failed to geocode address", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
