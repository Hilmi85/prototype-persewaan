<?php

return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    'qris_channels' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MIDTRANS_QRIS_CHANNELS', 'other_qris'))
    ))),
    'notification_url' => env('MIDTRANS_NOTIFICATION_URL'),
    'status_sync_seconds' => max(10, (int) env('MIDTRANS_STATUS_SYNC_SECONDS', 15)),
];
