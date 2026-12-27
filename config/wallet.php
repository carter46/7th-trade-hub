<?php

return [
    'default_provider' => env('WALLET_PROVIDER', 'manual'),

    // Hides and blocks the user withdrawal and bank account pages while false.
    'withdrawals_enabled' => (bool) env('WALLET_WITHDRAWALS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Allowed withdrawal banks (kept for historical bank records)
    |--------------------------------------------------------------------------
    | Matched case-insensitively against bank names. Heritage Bank is
    | excluded (license revoked). Duplicate user labels are deduped by code.
    */
    'allowed_bank_patterns' => [
        'access bank',
        'citibank',
        'ecobank',
        'fidelity bank',
        'first bank',
        'fcmb',
        'first city monument',
        'globus bank',
        'guaranty trust',
        'gtbank',
        'jaiz bank',
        'keystone bank',
        'lotus bank',
        'optimus bank',
        'parallex bank',
        'polaris bank',
        'premium trust bank',
        'providus bank',
        'stanbic ibtc',
        'sterling bank',
        'suntrust bank',
        'titan trust bank',
        'union bank',
        'united bank for africa',
        'uba',
        'unity bank',
        'wema bank',
        'zenith bank',
        '9psb',
        '9 payment service bank',
        '9mobile',
        'hope payment service bank',
        'moneymaster psb',
        'palmpay',
        'opay',
        'moniepoint',
        'kuda',
    ],

    'excluded_bank_patterns' => [
        'heritage bank',
    ],
];
