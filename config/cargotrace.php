<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CargoTrace Group Scenario Configuration
    |--------------------------------------------------------------------------
    |
    | Configurable operational rules for ETA delay detection and group-specific
    | demonstration scenarios (e.g., Group A: 12h, Group B: 18h, Group C: 24h).
    |
    */
    'scenario_name' => env('CARGOTRACE_SCENARIO_NAME', 'Group A - Southeast Asia to Europe'),
    'delay_threshold_hours' => (float) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 12),
    'primary_kpi' => env('CARGOTRACE_PRIMARY_KPI', 'On-Time Delivery Rate'),

    'severity_bands' => [
        'low_max_hours' => 6,
        'medium_max_hours' => 24,
    ],

    'external_api_timeout_seconds' => (int) env('CARGOTRACE_EXTERNAL_API_TIMEOUT', 5),
];
