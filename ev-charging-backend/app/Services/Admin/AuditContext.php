<?php

namespace App\Services\Admin;

/**
 * AuditContext Service
 * 
 * Request-scoped service for storing and retrieving audit context.
 * This service acts as a bridge between the HTTP middleware layer
 * and the model observer layer, allowing observers to access HTTP
 * request context when logging database changes.
 * 
 * The context typically includes:
 * - admin_id: ID of the authenticated admin
 * - admin_email: Email of the authenticated admin
 * - admin_role: Role of the authenticated admin
 * - ip_address: IP address of the request
 * - user_agent: User agent string from the request
 * - http_method: HTTP method (GET, POST, PUT, etc.)
 * - endpoint_path: The API endpoint path
 * - status_code: HTTP response status code (set after response)
 */
class AuditContext
{
    /**
     * Storage for the audit context data
     *
     * @var array|null
     */
    private ?array $context = null;

    /**
     * Set the audit context for the current request
     *
     * @param array $context Context data to store
     * @return void
     */
    public function setContext(array $context): void
    {
        $this->context = $context;
    }

    /**
     * Get the current audit context
     *
     * @return array|null The stored context or null if not set
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * Clear the audit context
     * 
     * This should be called after the request is complete
     * to prevent context leakage between requests.
     *
     * @return void
     */
    public function clearContext(): void
    {
        $this->context = null;
    }

    /**
     * Check if audit context has been set
     *
     * @return bool True if context exists, false otherwise
     */
    public function hasContext(): bool
    {
        return $this->context !== null;
    }
}
