<?php

namespace App\Exceptions;

use Exception;

/**
 * Exception thrown when FCM quota has been exceeded
 */
class FCMQuotaExceededException extends Exception
{
    /**
     * Create a new FCMQuotaExceededException instance
     *
     * @param string $message
     * @param int $code
     * @param \Throwable|null $previous
     */
    public function __construct(
        string $message = 'FCM quota exceeded. Please try again later.',
        int $code = 429,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
