<?php 
return [
    'courier' => [
        'soap_url'         => env('COURIER_SOAP_URL', 'http://127.0.0.1:8000/api/soap/courier'),
        'max_weight_grams' => 31500,
    ],
    'shopify' => [
        'client_secret' => env('SHOPIFY_CLIENT_SECRET'),
        'api_version'   => '2026-10',
    ],
];