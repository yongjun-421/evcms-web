<?php

namespace App\Services\Ocpp;

use Illuminate\Support\Facades\Log;

class OcppErrorHandler
{
    /**
     * OCPP 2.0.1 Error Codes
     */
    public const ERROR_FORMATION_VIOLATION = 'FormationViolation';
    public const ERROR_PROTOCOL_ERROR = 'ProtocolError';
    public const ERROR_NOT_SUPPORTED = 'NotSupported';
    public const ERROR_INTERNAL_ERROR = 'InternalError';
    public const ERROR_SECURITY_ERROR = 'SecurityError';
    public const ERROR_PROPERTY_CONSTRAINT_VIOLATION = 'PropertyConstraintViolation';
    public const ERROR_OCCURRENCE_CONSTRAINT_VIOLATION = 'OccurrenceConstraintViolation';
    public const ERROR_TYPE_CONSTRAINT_VIOLATION = 'TypeConstraintViolation';
    public const ERROR_GENERIC_ERROR = 'GenericError';

    /**
     * Error code descriptions
     */
    private const ERROR_DESCRIPTIONS = [
        self::ERROR_FORMATION_VIOLATION => 'Message format is invalid or does not conform to OCPP specification',
        self::ERROR_PROTOCOL_ERROR => 'Message violates OCPP protocol rules',
        self::ERROR_NOT_SUPPORTED => 'Requested action is not supported by this implementation',
        self::ERROR_INTERNAL_ERROR => 'An internal error occurred while processing the request',
        self::ERROR_SECURITY_ERROR => 'Security validation failed',
        self::ERROR_PROPERTY_CONSTRAINT_VIOLATION => 'Property constraint violation in message',
        self::ERROR_OCCURRENCE_CONSTRAINT_VIOLATION => 'Occurrence constraint violation in message',
        self::ERROR_TYPE_CONSTRAINT_VIOLATION => 'Type constraint violation in message',
        self::ERROR_GENERIC_ERROR => 'A generic error occurred',
    ];

    /**
     * Send OCPP error response
     *
     * @param string $uniqueId Message unique ID
     * @param string $errorCode OCPP error code
     * @param string $errorDescription Custom error description (optional)
     * @param array $errorDetails Additional error details (optional)
     * @return array OCPP CallError message [4, uniqueId, errorCode, errorDescription, errorDetails]
     */
    public static function sendError(
        string $uniqueId,
        string $errorCode,
        string $errorDescription = '',
        array $errorDetails = []
    ): array {
        // Use default description if not provided
        if (empty($errorDescription)) {
            $errorDescription = self::ERROR_DESCRIPTIONS[$errorCode] ?? 'An error occurred';
        }

        // Log the error
        Log::error("OCPP Error Response", [
            'unique_id' => $uniqueId,
            'error_code' => $errorCode,
            'error_description' => $errorDescription,
            'error_details' => $errorDetails
        ]);

        // Return OCPP CallError message format
        // [4, uniqueId, errorCode, errorDescription, errorDetails]
        return [
            4, // CallError message type
            $uniqueId,
            $errorCode,
            $errorDescription,
            $errorDetails
        ];
    }

    /**
     * Create FormationViolation error
     *
     * @param string $uniqueId
     * @param string $description
     * @return array
     */
    public static function formationViolation(string $uniqueId, string $description = ''): array
    {
        return self::sendError($uniqueId, self::ERROR_FORMATION_VIOLATION, $description);
    }

    /**
     * Create ProtocolError
     *
     * @param string $uniqueId
     * @param string $description
     * @return array
     */
    public static function protocolError(string $uniqueId, string $description = ''): array
    {
        return self::sendError($uniqueId, self::ERROR_PROTOCOL_ERROR, $description);
    }

    /**
     * Create NotSupported error
     *
     * @param string $uniqueId
     * @param string $action
     * @return array
     */
    public static function notSupported(string $uniqueId, string $action = ''): array
    {
        $description = $action ? "Action '{$action}' is not supported" : '';
        return self::sendError($uniqueId, self::ERROR_NOT_SUPPORTED, $description);
    }

    /**
     * Create InternalError
     *
     * @param string $uniqueId
     * @param string $description
     * @return array
     */
    public static function internalError(string $uniqueId, string $description = ''): array
    {
        return self::sendError($uniqueId, self::ERROR_INTERNAL_ERROR, $description);
    }

    /**
     * Create SecurityError
     *
     * @param string $uniqueId
     * @param string $description
     * @return array
     */
    public static function securityError(string $uniqueId, string $description = ''): array
    {
        return self::sendError($uniqueId, self::ERROR_SECURITY_ERROR, $description);
    }

    /**
     * Get default description for error code
     *
     * @param string $errorCode
     * @return string
     */
    public static function getErrorDescription(string $errorCode): string
    {
        return self::ERROR_DESCRIPTIONS[$errorCode] ?? 'Unknown error';
    }

    /**
     * Check if error code is valid
     *
     * @param string $errorCode
     * @return bool
     */
    public static function isValidErrorCode(string $errorCode): bool
    {
        return isset(self::ERROR_DESCRIPTIONS[$errorCode]);
    }

    /**
     * Get all supported error codes
     *
     * @return array
     */
    public static function getSupportedErrorCodes(): array
    {
        return array_keys(self::ERROR_DESCRIPTIONS);
    }
}
