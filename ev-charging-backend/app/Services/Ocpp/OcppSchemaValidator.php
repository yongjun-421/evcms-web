<?php

namespace App\Services\Ocpp;

use JsonSchema\Validator;
use JsonSchema\Constraints\Constraint;
use Illuminate\Support\Facades\Log;

class OcppSchemaValidator
{
    /**
     * Cached schemas
     *
     * @var array
     */
    private array $schemas = [];

    /**
     * Path to OCPP 2.0.1 schemas
     *
     * @var string
     */
    private string $schemaPath;

    /**
     * Supported OCPP message types
     *
     * @var array
     */
    private const SUPPORTED_MESSAGES = [
        'BootNotification',
        'StatusNotification',
        'TransactionEvent',
        'MeterValues',
        'Heartbeat',
        'Authorize',
        'DataTransfer',
        'FirmwareStatusNotification',
        'LogStatusNotification',
        'NotifyChargingLimit',
        'NotifyCustomerInformation',
        'NotifyDisplayMessages',
        'NotifyEVChargingNeeds',
        'NotifyEVChargingSchedule',
        'NotifyEvent',
        'NotifyMonitoringReport',
        'NotifyReport',
        'PublishFirmwareStatusNotification',
        'ReportChargingProfiles',
        'ReservationStatusUpdate',
        'SecurityEventNotification',
        'SignCertificate',
    ];

    public function __construct()
    {
        $this->schemaPath = storage_path('ocpp-schemas/2.0.1');
    }

    /**
     * Validate OCPP message payload against schema
     *
     * @param string $action OCPP action name (e.g., 'BootNotification')
     * @param array $payload Message payload to validate
     * @return bool
     * @throws \Exception
     */
    public function validate(string $action, array $payload): bool
    {
        // Check if action is supported
        if (!in_array($action, self::SUPPORTED_MESSAGES)) {
            throw new \Exception("Unsupported OCPP action: {$action}");
        }

        // Load schema if not cached
        if (!isset($this->schemas[$action])) {
            $this->loadSchema($action);
        }

        $schema = $this->schemas[$action];

        if (!$schema) {
            throw new \Exception("Schema not found for action: {$action}");
        }

        // Convert payload to object for validation
        $data = json_decode(json_encode($payload));

        // Create validator
        $validator = new Validator();
        $validator->validate($data, $schema, Constraint::CHECK_MODE_TYPE_CAST);

        if (!$validator->isValid()) {
            $errors = [];
            foreach ($validator->getErrors() as $error) {
                $errors[] = sprintf("[%s] %s", $error['property'], $error['message']);
            }

            Log::warning("OCPP schema validation failed", [
                'action' => $action,
                'errors' => $errors,
                'payload' => $payload
            ]);

            return false;
        }

        return true;
    }

    /**
     * Load schema from file
     *
     * @param string $action
     * @return void
     * @throws \Exception
     */
    private function loadSchema(string $action): void
    {
        $schemaFile = "{$this->schemaPath}/{$action}Request.json";

        // Check if schema file exists
        if (!file_exists($schemaFile)) {
            // For development/testing, create a minimal schema structure
            // In production, actual OCPP 2.0.1 schemas should be placed in storage/ocpp-schemas/2.0.1/
            Log::warning("OCPP schema file not found, using minimal validation", [
                'action' => $action,
                'expected_path' => $schemaFile
            ]);

            // Create a minimal schema that accepts any object
            $this->schemas[$action] = json_decode(json_encode([
                'type' => 'object',
                'properties' => []
            ]));

            return;
        }

        try {
            $schemaContent = file_get_contents($schemaFile);
            $this->schemas[$action] = json_decode($schemaContent);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception("Invalid JSON in schema file: " . json_last_error_msg());
            }
        } catch (\Exception $e) {
            Log::error("Failed to load OCPP schema", [
                'action' => $action,
                'file' => $schemaFile,
                'error' => $e->getMessage()
            ]);

            throw new \Exception("Failed to load schema for {$action}: " . $e->getMessage());
        }
    }

    /**
     * Check if schema file exists for action
     *
     * @param string $action
     * @return bool
     */
    public function hasSchema(string $action): bool
    {
        $schemaFile = "{$this->schemaPath}/{$action}Request.json";
        return file_exists($schemaFile);
    }

    /**
     * Get list of supported message types
     *
     * @return array
     */
    public function getSupportedMessages(): array
    {
        return self::SUPPORTED_MESSAGES;
    }
}
