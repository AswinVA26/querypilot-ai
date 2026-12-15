<?php

return [
    'connection' => env('ANALYTICS_DB_CONNECTION', env('DB_CONNECTION', 'mysql')),
    'max_rows' => (int) env('QUERY_MAX_ROWS', 500),
    'timeout_seconds' => (int) env('QUERY_TIMEOUT_SECONDS', 10),
    'allowed_schemas' => array_filter(explode(',', env('ANALYTICS_ALLOWED_SCHEMAS', ''))),
];
