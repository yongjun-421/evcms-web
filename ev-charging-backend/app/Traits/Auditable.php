<?php

namespace App\Traits;

use App\Observers\AuditObserver;

/**
 * Auditable Trait
 * 
 * This trait enables automatic audit logging for Eloquent models.
 * When added to a model, it automatically registers the model with
 * the AuditObserver, which captures created, updated, and deleted events.
 * 
 * Usage:
 * ```php
 * class Station extends Model
 * {
 *     use Auditable;
 * 
 *     // Optionally override to exclude specific fields from audit logs
 *     public function getAuditExcludedFields(): array
 *     {
 *         return ['internal_notes', 'cache_data'];
 *     }
 * }
 * ```
 * 
 * Requirements: 9.1, 9.2, 9.3, 9.4
 */
trait Auditable
{
    /**
     * Boot the Auditable trait for a model.
     * 
     * This method is automatically called by Laravel when the model is booted.
     * It registers the AuditObserver to listen for model events (created, updated, deleted).
     * 
     * Requirement 9.1: When a developer adds a trait to a model, the system SHALL automatically audit that model's changes
     * Requirement 9.2: When a model uses the audit trait, the system SHALL capture created, updated, and deleted events
     *
     * @return void
     */
    public static function bootAuditable(): void
    {
        static::observe(AuditObserver::class);
    }

    /**
     * Get the list of fields that should be excluded from audit logs.
     * 
     * Models can override this method to specify which fields should not
     * be included in the old_data and new_data snapshots. This is useful
     * for excluding internal fields, cached data, or other non-critical
     * information that would clutter the audit logs.
     * 
     * By default, no fields are excluded. Sensitive fields like passwords
     * and tokens are automatically masked by the AuditObserver regardless
     * of this configuration.
     * 
     * Requirement 9.4: When audit logging is added to a model, the system SHALL require no additional configuration beyond adding the trait
     *
     * @return array Array of field names to exclude from audit logs
     */
    public function getAuditExcludedFields(): array
    {
        return [];
    }
}

