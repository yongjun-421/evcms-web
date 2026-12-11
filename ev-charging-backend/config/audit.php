<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit Logging Enabled
    |--------------------------------------------------------------------------
    |
    | This option controls whether audit logging is enabled for the application.
    | When disabled, no audit logs will be created for admin actions or model
    | changes. This can be useful for testing or development environments.
    |
    */

    'enabled' => env('AUDIT_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Excluded Paths
    |--------------------------------------------------------------------------
    |
    | These paths will be excluded from audit logging. This is useful for
    | filtering out health checks, metrics endpoints, and other non-critical
    | operations that would create unnecessary noise in the audit logs.
    |
    | Paths can be exact matches or use wildcards (e.g., /api/admin/health/*).
    |
    */

    'excluded_paths' => array_filter(explode(',', env('AUDIT_EXCLUDED_PATHS', ''))),

    /*
    |--------------------------------------------------------------------------
    | Sensitive Fields
    |--------------------------------------------------------------------------
    |
    | These field names will be masked with asterisks in audit logs to prevent
    | sensitive information from being stored. The masking is case-insensitive
    | and checks if the field name contains any of these keywords.
    |
    */

    'sensitive_fields' => array_filter(explode(',', env('AUDIT_SENSITIVE_FIELDS', 
        'password,token,credit_card,cvv,ssn,api_key,secret,access_token,refresh_token'))),

    /*
    |--------------------------------------------------------------------------
    | Retention Days
    |--------------------------------------------------------------------------
    |
    | The number of days to retain audit logs before archiving or deletion.
    | This helps manage database size while maintaining compliance requirements.
    | Set to 0 to keep logs indefinitely.
    |
    */

    'retention_days' => env('AUDIT_LOG_RETENTION_DAYS', 365),

    /*
    |--------------------------------------------------------------------------
    | Auditable Models
    |--------------------------------------------------------------------------
    |
    | List of models that should be automatically audited. These models should
    | use the Auditable trait. This configuration is primarily for reference
    | and documentation purposes, as the actual auditing is controlled by
    | the trait and observer registration.
    |
    */

    'auditable_models' => [
        \App\Models\Station::class,
        \App\Models\Charger::class,
        \App\Models\Admin::class,
        \App\Models\Member::class,
        \App\Models\Notification::class,
        \App\Models\MembershipTier::class,
        \App\Models\MembershipPlan::class,
        \App\Models\Voucher::class,
    ],

];
