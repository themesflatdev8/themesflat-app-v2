<?php

use Illuminate\Support\Str;

return [
    'api_key' => env('SHOPIFY_API_KEY', ''),
    'api_secret' => env('SHOPIFY_API_SECRET', ''),
    'api_version' => '2025-07',
    'scope'        => implode(',', [
        'read_products',
        'write_products',
        'read_orders',
        'write_orders',
        'read_orders',
        'read_discounts',
        'write_discounts',
        'read_files',
        'write_files',
        'read_locations',
        'read_metaobjects',
        'write_metaobjects',
        'read_metaobject_definitions',
        'read_gift_cards',
        'write_gift_cards',
    ]),
];
