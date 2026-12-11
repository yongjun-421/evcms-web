<?php

return [
    'provider' => env('TRIP_ROUTING_PROVIDER', 'google'),
    // Server-side key. Never include this key in a mobile API response.
    'google_api_key' => env('GOOGLE_ROUTES_API_KEY'),
    // OSRM is retained only as an explicitly configured development alternative.
    'base_url' => rtrim(env('TRIP_ROUTING_BASE_URL', 'https://router.project-osrm.org'), '/'),
    'consumption_kwh_per_km' => 0.20,
    'reserve_percent' => 10,
    'candidate_limit' => 3,
];
