<?php

namespace App\Http\Middleware;

use App\Services\Admin\AuditContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuditMiddleware
 * 
 * HTTP middleware that captures request context for audit logging.
 * This middleware extracts admin authentication details, IP address,
 * user agent, and other HTTP metadata, then stores it in the AuditContext
 * service for use by model observers.
 * 
 * The middleware handles errors gracefully to ensure that audit logging
 * failures do not block API requests.
 */
class AuditMiddleware
{
    /**
     * The AuditContext service instance
     *
     * @var AuditContext
     */
    protected AuditContext $auditContext;

    /**
     * Create a new middleware instance.
     *
     * @param AuditContext $auditContext
     */
    public function __construct(AuditContext $auditContext)
    {
        $this->auditContext = $auditContext;
    }

    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if audit logging is enabled
        if (!config('audit.enabled', true)) {
            return $next($request);
        }

        // Check if this path should be logged
        if (!$this->shouldLog($request)) {
            return $next($request);
        }

        try {
            // Store audit context before processing the request
            $this->storeAuditContext($request);
        } catch (\Exception $e) {
            // Log the error but don't block the request
            Log::error('Failed to store audit context', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'path' => $request->path(),
            ]);
        }

        // Process the request
        $response = $next($request);

        try {
            // Update context with response status code
            if ($this->auditContext->hasContext()) {
                $context = $this->auditContext->getContext();
                $context['status_code'] = $response->getStatusCode();
                $this->auditContext->setContext($context);
            }
        } catch (\Exception $e) {
            // Log the error but don't block the response
            Log::error('Failed to update audit context with status code', [
                'error' => $e->getMessage(),
                'path' => $request->path(),
            ]);
        }

        return $response;
    }

    /**
     * Determine if the request should be logged.
     * 
     * Checks against the excluded paths configuration to filter out
     * health checks, metrics, and other non-critical endpoints.
     *
     * @param Request $request
     * @return bool
     */
    protected function shouldLog(Request $request): bool
    {
        $excludedPaths = config('audit.excluded_paths', []);
        
        if (empty($excludedPaths)) {
            return true;
        }

        $currentPath = '/' . trim($request->path(), '/');

        foreach ($excludedPaths as $excludedPath) {
            $excludedPath = '/' . trim($excludedPath, '/');
            
            // Exact match
            if ($currentPath === $excludedPath) {
                return false;
            }

            // Wildcard match (e.g., /api/admin/health/*)
            if (str_ends_with($excludedPath, '/*')) {
                $prefix = rtrim($excludedPath, '/*');
                if (str_starts_with($currentPath, $prefix)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Store the audit context from the request.
     * 
     * Extracts admin authentication details, IP address, user agent,
     * HTTP method, and endpoint path, then stores them in the AuditContext
     * service for later use by model observers.
     *
     * @param Request $request
     * @return void
     */
    protected function storeAuditContext(Request $request): void
    {
        $context = [
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'http_method' => $request->method(),
            'endpoint_path' => '/' . trim($request->path(), '/'),
        ];

        // Add admin context if authenticated
        if (Auth::check()) {
            $admin = Auth::user();
            $context['admin_id'] = $admin->id;
            $context['admin_email'] = $admin->email ?? null;
            $context['admin_role'] = $admin->role ?? null;
        }

        $this->auditContext->setContext($context);
    }
}
