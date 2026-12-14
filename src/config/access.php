<?php

return [
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('APP_ALLOWED_IPS', '79.11.246.125,85.122.226.42')),
    ))),
];
