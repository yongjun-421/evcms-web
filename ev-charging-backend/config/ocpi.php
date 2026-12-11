<?php

return [
    // This first milestone is deliberately a local connection demo.
    'enabled' => env('OCPI_DEMO_ENABLED', false),
    'local_demo_charge_points' => ['FYP-LOCAL-DEMO-A-AC', 'FYP-LOCAL-DEMO-A-CCS', 'FYP-LOCAL-DEMO-A-CHADEMO'],
    'base_url' => rtrim(env('OCPI_BASE_URL', 'http://127.0.0.1:8000/ocpi'), '/'),
    'version' => '2.2.1',
    'role' => ['role' => 'EMSP', 'country_code' => 'MY', 'party_id' => 'FYP',
        'business_details' => ['name' => 'FYP Local Mobility Provider']],
    'demo_cpo_role' => ['role' => 'CPO', 'country_code' => 'MY', 'party_id' => 'FYP',
        'business_details' => ['name' => 'FYP Local Charging Network']],
];
