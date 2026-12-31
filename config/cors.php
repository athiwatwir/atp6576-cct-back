<?php

$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('FRONTEND_URL', '*'))
)));

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $origins === [] ? ['*'] : $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    // เบราว์เซอร์จำผล preflight 2 ชั่วโมง ไม่ต้องขออนุญาตซ้ำทุกคำขอ
    'max_age' => 7200,

    'supports_credentials' => false,

];
