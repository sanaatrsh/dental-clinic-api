<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | This API uses stateless token authentication (Sanctum personal access
    | tokens sent as `Authorization: Bearer <token>`), so credentialed CORS
    | is not required and a wildcard origin is safe. To lock the API down to
    | the clinic's frontend only, replace `*` in `allowed_origins` with the
    | frontend origin(s), e.g. ['https://clinic.example.com'].
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
