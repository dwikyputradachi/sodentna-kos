<?php

return [
    'property_id' => (int) env('SODENTNA_PROPERTY_ID', 0),
    'bank' => env('SODENTNA_BANK'),
    'account' => env('SODENTNA_BANK_ACCOUNT'),
    'holder' => env('SODENTNA_BANK_HOLDER'),
    'owner_alerts' => env('SODENTNA_OWNER_ALERTS', false),
    'owner_phone' => env('SODENTNA_OWNER_WA'),
    'interval' => (int) env('SODENTNA_ALERT_MINUTES', 10),
];
