<?php

/**
 * Canonical platform product slugs per service type.
 * Empty array = remove every product under that type.
 * retired_services = entire service rows removed from catalog after products are deleted.
 */
return [
    'retired_services' => [
        'website_template',
        'vps',
        'document_template',
        'receipt',
        'vpn',
        'proxy',
        'smtp',
    ],

    'domain' => [
        'domain-registration',
    ],
    'website_package' => [
        'online-banking-v1',
        'online-banking-v2',
        'online-banking-v3',
        'shipment-and-logistics-website',
        'investment-broker-website',
        'real-estate-website',
        'law-firm-website',
        'celebrity-management-website',
        'pet-website',
    ],
    'vpn' => [],
    'proxy' => [],
    'smtp' => [],
    'email' => [
        'business-email-starter',
    ],
    'virtual_phone' => [
        'us-virtual-number',
        'uk-virtual-number',
        'sms-ready-number',
    ],
    'document_template' => [],
    'receipt' => [],
    'document' => [
        'employment-agreement',
        'nda-bundle',
        'sales-contract-pack',
        'invoice-receipt-set',
        'payment-receipt-template',
        'sales-receipt-pack',
    ],
    'social_service' => [
        'instagram-growth-pack',
        'tiktok-engagement-boost',
        'youtube-views-lite',
        'twitter-audience-pack',
        'facebook-growth-pack',
    ],
    'website_template' => [],
    'vps' => [],
];
