<?php

namespace App\Http\Middleware;

use App\Models\OcpiPartner;
use App\Services\Ocpi\OcpiResponse;
use Closure;
use Illuminate\Http\Request;

class OcpiAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        if (!config('ocpi.enabled') || !app()->environment(['local', 'testing'])) {
            return OcpiResponse::make(null, 2000, 'Local OCPI demo is disabled', 404);
        }
        $header = $request->header('Authorization', '');
        if (!preg_match('/^Token ([A-Za-z0-9+\/=]+)$/i', $header, $match)) {
            return OcpiResponse::make(null, 2000, 'Invalid credentials', 401);
        }
        $token = base64_decode($match[1], true);
        if ($token === false || strlen($token) < 1 || strlen($token) > 64 || base64_encode($token) !== $match[1]) {
            return OcpiResponse::make(null, 2000, 'Invalid credentials', 401);
        }
        $partner = OcpiPartner::where('incoming_token_hash', hash('sha256', $token))->first();
        if (!$partner || $partner->status === 'disconnected'
            || ($partner->status === 'pending' && (!$partner->bootstrap_expires_at || $partner->bootstrap_expires_at->isPast()))) {
            return OcpiResponse::make(null, 2000, 'Invalid or expired credentials', 401);
        }
        $request->attributes->set('ocpi_partner', $partner);
        return $next($request);
    }
}
