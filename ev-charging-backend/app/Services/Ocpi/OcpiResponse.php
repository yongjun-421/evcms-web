<?php

namespace App\Services\Ocpi;

class OcpiResponse
{
    public static function make(mixed $data = null, int $code = 1000, string $message = 'Success', int $http = 200)
    {
        $body = ['status_code' => $code, 'status_message' => $message, 'timestamp' => now()->utc()->toIso8601String()];
        if ($data !== null) $body['data'] = $data;
        return response()->json($body, $http)->header('Cache-Control', 'no-store');
    }
}
