<?php

namespace App\Http\Controllers\Ocpi;

use App\Http\Controllers\Controller;
use App\Models\OcpiPartner;
use App\Services\Ocpi\OcpiResponse;
use App\Services\Ocpi\PartnerDiscovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ConnectionController extends Controller
{
    public function versions()
    {
        return OcpiResponse::make([['version' => '2.2.1', 'url' => config('ocpi.base_url').'/2.2.1']]);
    }

    public function details(Request $request)
    {
        $endpoints = [
            ['identifier' => 'credentials', 'role' => 'SENDER', 'url' => config('ocpi.base_url').'/2.2.1/credentials'],
        ];
        if (!$this->isDemoDriverProvider($request->attributes->get('ocpi_partner'))) {
            $endpoints[] = ['identifier' => 'commands', 'role' => 'SENDER', 'url' => config('ocpi.base_url').'/2.2.1/commands'];
        }
        return OcpiResponse::make(['version' => '2.2.1', 'endpoints' => $endpoints]);
    }

    private function isDemoDriverProvider(OcpiPartner $partner): bool
    {
        return $partner->is_simulated && $partner->role === 'EMSP';
    }

    private function credentials(OcpiPartner $partner): array
    {
        $role = config($this->isDemoDriverProvider($partner) ? 'ocpi.demo_cpo_role' : 'ocpi.role');
        return ['token' => $partner->incoming_token, 'url' => config('ocpi.base_url').'/versions', 'roles' => [$role]];
    }

    public function exchange(Request $request, PartnerDiscovery $discovery)
    {
        $authenticated = $request->attributes->get('ocpi_partner');
        return DB::transaction(function () use ($request, $discovery, $authenticated) {
            $partner = OcpiPartner::lockForUpdate()->findOrFail($authenticated->id);
            // A request may have waited behind rotation/revocation after authentication.
            if ($partner->incoming_token_hash !== $authenticated->incoming_token_hash) {
                return OcpiResponse::make(null, 2000, 'Credentials changed; authenticate again', 401);
            }
            $method = $request->method();
            if (($method === 'POST' && $partner->status !== 'pending') || ($method !== 'POST' && $partner->status !== 'connected')) {
                return OcpiResponse::make(null, 2000, 'Method is not valid for this registration state', 405);
            }
            if ($method === 'GET') return OcpiResponse::make($this->credentials($partner));
            if ($method === 'DELETE') {
                $partner->update(['status' => 'disconnected', 'incoming_token_hash' => null, 'incoming_token' => null,
                    'outgoing_token' => null, 'bootstrap_expires_at' => null, 'endpoints' => null, 'roles' => null, 'versions_url' => null]);
                return OcpiResponse::make();
            }
            $validator = Validator::make($request->all(), [
                'token' => ['required', 'string', 'max:64', 'regex:/^[\x21-\x7E]+$/'],
                'url' => ['required', 'string', 'max:2048', 'url:http,https'],
                'roles' => ['required', 'array', 'size:1'],
                'roles.0.role' => ['required', 'in:'.$partner->role],
                'roles.0.country_code' => ['required', 'in:'.$partner->country_code],
                'roles.0.party_id' => ['required', 'in:'.$partner->party_id],
                'roles.0.business_details.name' => ['required', 'string', 'max:100'],
            ]);
            if ($validator->fails()) return OcpiResponse::make(null, 2001, 'Invalid credentials payload or partner identity', 400);
            $data = $validator->validated();
            try {
                $endpoints = $discovery->discover($data['url'], $data['token'], $partner);
            } catch (\Throwable $error) {
                // Never return upstream payloads or tokens to a client/log.
                return OcpiResponse::make(null, 3001, 'Could not validate partner endpoints; connection unchanged', 200);
            }
            $token = Str::random(48);
            $partner->update(['status' => 'connected', 'incoming_token' => $token,
                'incoming_token_hash' => hash('sha256', $token), 'outgoing_token' => $data['token'],
                'versions_url' => $data['url'], 'roles' => $data['roles'], 'endpoints' => $endpoints,
                'bootstrap_expires_at' => null, 'connected_at' => now()]);
            return OcpiResponse::make($this->credentials($partner));
        });
    }
}
