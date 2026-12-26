<?php

return [

    /*
    | Prefer DB service_categories → product_types → platform_products when
    | hierarchy tables have rows. Config remains seed defaults / dual-read fallback.
    */
    'use_db_hierarchy' => env('CATALOG_USE_DB_HIERARCHY', true),

    'types' => [
        'website_template' => [
            'label' => 'Website Templates',
            'icon' => 'listings',
            'default_route' => 'website-listings',
            'short_description' => 'Ready-to-launch website designs for businesses and creators.',
            'hero_title' => 'Website Templates',
            'hero_subtitle' => 'Browse polished templates you can adapt to your brand.',
            'benefits' => [
                'Modern layouts ready for customization',
                'Responsive across devices',
                'Clear handoff for developers or DIY edits',
            ],
            'faq' => [
                ['q' => 'Can I edit the template after purchase?', 'a' => 'Yes. You receive files or access details so you can customize the design.'],
                ['q' => 'Is hosting included?', 'a' => 'Templates are design assets. Hosting is separate unless noted on the product.'],
            ],
        ],
        'website_package' => [
            'label' => 'Website Packages',
            'icon' => 'inventory',
            'default_route' => 'website-listings',
            'card_image' => 'assets/images/Website_Services.jpg',
            'banner_image' => 'assets/images/Website_Services.jpg',
            'short_description' => 'Scripts, templates, and custom websites with demos and support windows.',
            'hero_title' => 'Website Packages',
            'hero_subtitle' => 'Choose from scripts, templates, and custom websites.',
            'benefits' => [
                'Scripts, templates, and custom websites',
                'Demo environments to preview before you buy',
                'Defined support period on eligible options',
            ],
            'faq' => [
                ['q' => 'How do demos work?', 'a' => 'Eligible packages include a demo URL and login so you can explore before checkout.'],
            ],
        ],
        'receipt' => [
            'label' => 'Receipt',
            'icon' => 'listings',
            'default_route' => 'services',
            'short_description' => 'Invoice and payment receipt templates ready to customize.',
            'hero_title' => 'Receipt Templates',
            'hero_subtitle' => 'Professional receipts and invoice sets for everyday business.',
            'benefits' => [
                'Invoice and payment receipt formats',
                'Editable after purchase',
                'Clear pricing before checkout',
            ],
            'faq' => [
                ['q' => 'Can I customize fields?', 'a' => 'Yes. Templates are editable starting points for your business details.'],
            ],
        ],
        'document' => [
            'label' => 'Documents',
            'icon' => 'listings',
            'default_route' => 'services',
            'short_description' => 'Receipts, contracts, HR, and legal document templates ready to customize.',
            'hero_title' => 'Business Documents',
            'hero_subtitle' => 'Receipts, agreements, contracts, and HR templates you can edit after purchase.',
            'benefits' => [
                'Structured templates for common business needs',
                'Receipts, contracts, HR, and legal categories',
                'Editable after purchase',
            ],
            'faq' => [
                ['q' => 'Are these legal advice?', 'a' => 'No. Templates are starting points. Have a qualified professional review critical documents.'],
            ],
        ],
        'virtual_phone' => [
            'label' => 'Virtual Phone Numbers',
            'icon' => 'support',
            'default_route' => 'services',
            'short_description' => 'Local and international virtual numbers for business and verification.',
            'hero_title' => 'Virtual Phone Numbers',
            'hero_subtitle' => 'Choose regions and plans that fit your workflow.',
            'benefits' => [
                'Multiple regions available',
                'Flexible plan durations',
                'Clear pricing before checkout',
            ],
            'faq' => [
                ['q' => 'How quickly is a number provisioned?', 'a' => 'Most orders are fulfilled after payment confirmation according to the product notes.'],
            ],
        ],
        'domain' => [
            'label' => 'Domains',
            'icon' => 'storefront',
            'default_route' => 'services',
            'card_image' => 'assets/images/Website_Services.jpg',
            'banner_image' => 'assets/images/Website_Services.jpg',
            'short_description' => 'Domain registration and transfer assistance.',
            'hero_title' => 'Domain Services',
            'hero_subtitle' => 'Register or transfer domains with clear next steps.',
            'benefits' => [
                'Registration and transfer options',
                'Straightforward pricing',
                'Guided fulfillment after payment',
            ],
            'faq' => [
                ['q' => 'Who owns the domain after purchase?', 'a' => 'Ownership and registrar details are confirmed during fulfillment for your order.'],
            ],
        ],
        'email' => [
            'label' => 'Email Services',
            'icon' => 'messages',
            'default_route' => 'services',
            'short_description' => 'Business and team email mailboxes.',
            'hero_title' => 'Email Services',
            'hero_subtitle' => 'Professional mailboxes for solo operators and teams.',
            'benefits' => [
                'Business and team plans',
                'Predictable pricing',
                'Works alongside your domain setup',
            ],
            'faq' => [
                ['q' => 'Can I use my own domain?', 'a' => 'Yes, on eligible plans. See the product requirements for DNS setup.'],
            ],
        ],
        'social_service' => [
            'label' => 'Social Media Services',
            'icon' => 'analytics',
            'default_route' => 'services',
            'short_description' => 'Growth and engagement services for social platforms.',
            'hero_title' => 'Social Media Services',
            'hero_subtitle' => 'Filter Growth or Engagement packages for the outcome you want.',
            'benefits' => [
                'Growth and engagement categories',
                'Clear deliverable descriptions',
                'Protected platform checkout',
            ],
            'faq' => [
                ['q' => 'How do I choose Growth vs Engagement?', 'a' => 'Use the category filter: Growth focuses on audience size; Engagement focuses on interaction.'],
            ],
        ],
    ],

    /*
    | User-facing service groups (primary navigation on /services).
    | Defaults can be overridden via catalog_page_contents (scope=group).
    */
    'groups' => [
        'communication' => [
            'label' => 'Communication',
            'banner_image' => 'assets/images/Communication_1.jpg',
            'card_image' => 'assets/images/Communication_1.jpg',
            'short_description' => 'Email mailboxes and virtual phone numbers for business outreach.',
            'hero_title' => 'Communication',
            'hero_subtitle' => 'Stay reachable with professional email and virtual numbers.',
            'benefits' => [
                'Email and phone in one group',
                'Plan options for solo and team use',
                'Clear checkout on the platform',
            ],
            'faq' => [],
            'types' => ['email', 'virtual_phone'],
        ],
        'social-media' => [
            'label' => 'Social Media',
            'banner_image' => 'assets/images/Social_Media.jpg',
            'card_image' => 'assets/images/Social_Media.jpg',
            'short_description' => 'Growth and engagement services for social platforms.',
            'hero_title' => 'Social Media',
            'hero_subtitle' => 'Browse social services, then filter by Growth or Engagement.',
            'benefits' => [],
            'faq' => [],
            'types' => ['social_service'],
        ],
        'website-services' => [
            'label' => 'Website Services',
            'banner_image' => 'assets/images/Website_Services.jpg',
            'card_image' => 'assets/images/Website_Services.jpg',
            'short_description' => 'Scripts, templates, and custom websites.',
            'hero_title' => 'Website Services',
            'hero_subtitle' => 'Scripts, templates, and custom websites, plus domain services.',
            'benefits' => [
                'Scripts, templates, and custom websites',
                'Demos on eligible options',
                'Straightforward next steps after purchase',
            ],
            'faq' => [],
            'types' => ['website_package', 'domain'],
        ],
        'business-documents' => [
            'label' => 'Documents',
            'banner_image' => 'assets/images/Business_Documents.jpg',
            'card_image' => 'assets/images/Business_Documents.jpg',
            'short_description' => 'Receipts and editable business documents.',
            'hero_title' => 'Documents',
            'hero_subtitle' => 'Receipts and business documents ready to edit.',
            'benefits' => [
                'Receipts sit with the other document types',
                'Quick filters on the documents page',
                'Editable after purchase',
            ],
            'faq' => [],
            'types' => ['document'],
        ],
    ],

    /*
    | @deprecated Use groups. Kept for any leftover references during transition.
    */
    'divisions' => [
        'digital-services' => [
            'label' => 'Digital Services',
            'description' => 'Phone numbers, email, and social growth.',
            'types' => ['virtual_phone', 'email', 'social_service'],
        ],
        'web-solutions' => [
            'label' => 'Web Solutions',
            'description' => 'Scripts, templates, and custom websites.',
            'types' => ['website_package', 'domain'],
        ],
        'business-documents' => [
            'label' => 'Documents',
            'description' => 'Receipts and editable business documents.',
            'types' => ['document'],
        ],
    ],
];
