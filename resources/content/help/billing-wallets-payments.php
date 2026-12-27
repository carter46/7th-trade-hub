<?php

return [
    'slug' => 'billing-wallets-payments',
    'category_key' => 'billing',
    'title' => 'Billing, Wallets and Payments',
    'intro' => 'Fund your Naira wallet, understand deposits and withdrawals, and follow payment statuses through checkout and history.',
    'summary' => 'Wallet top-ups use Kora Pay checkout. Platform service orders can also be paid by Kora Pay or bank transfer at checkout when enabled.',
    'updated_at' => '2026-09-27',
    'hero_image' => 'assets/images/Business_Documents.jpg',
    'printable' => true,
    'related' => ['getting-started', 'browsing-purchasing-services', 'keeping-account-secure'],
    'platform_actions' => [
        ['label' => 'Wallet', 'route' => 'dashboard.wallet', 'auth' => true],
        ['label' => 'Services', 'route' => 'services'],
        ['label' => 'Support', 'route' => 'contact'],
    ],
    'sections' => [
        [
            'id' => 'funding',
            'nav' => 'Funding the Naira wallet',
            'title' => 'Funding the Naira wallet',
            'blocks' => [
                ['type' => 'paragraph', 'content' => 'Fund your wallet via Kora Pay checkout. Manual bank transfer is not used for wallet top-ups. It is only for paying platform service orders at checkout when the admin enables it. Withdrawals are temporarily unavailable.'],
                [
                    'type' => 'screenshot',
                    'title' => 'Wallet page',
                    'image' => 'assets/images/help/wallet.webp',
                    'caption' => 'Dashboard → Wallet for balances and actions.',
                    'size' => 'large',
                    'alignment' => 'center',
                    'alt' => 'Wallet page screenshot',
                ],
            ],
        ],
        [
            'id' => 'bank-deposits',
            'nav' => 'Wallet funding',
            'title' => 'Wallet funding',
            'blocks' => [
                ['type' => 'paragraph', 'content' => 'Use Dashboard → Wallet → Fund wallet for Kora Pay card or transfer checkout. Bank transfer at checkout is for platform service orders only, not wallet deposits.'],
                [
                    'type' => 'screenshot',
                    'title' => 'Deposit page',
                    'image' => 'assets/images/help/deposit.webp',
                    'caption' => 'Enter an amount and continue to Kora Pay checkout.',
                    'size' => 'large',
                    'alignment' => 'center',
                    'alt' => 'Deposit page screenshot',
                ],
                ['type' => 'important', 'title' => 'Use the exact reference', 'content' => 'Follow on-screen payment details so admins can match your transfer quickly.'],
            ],
        ],
        [
            'id' => 'balances',
            'nav' => 'Wallet balances',
            'title' => 'Wallet balances',
            'blocks' => [
                ['type' => 'paragraph', 'content' => 'Your available balance can be used for service checkout and eligible withdrawals. Pending deposits do not spend until approved.'],
            ],
        ],
        [
            'id' => 'checkout-payments',
            'nav' => 'Checkout payments',
            'title' => 'Checkout payments',
            'blocks' => [
                ['type' => 'paragraph', 'content' => 'At checkout you can pay from wallet balance, via the payment gateway, or by bank transfer to the company account (when enabled).'],
                [
                    'type' => 'screenshot',
                    'title' => 'Checkout',
                    'image' => 'assets/images/help/checkout.webp',
                    'caption' => 'Wallet-funded checkout confirmation.',
                    'size' => 'large',
                    'alignment' => 'center',
                    'alt' => 'Checkout payment screenshot',
                ],
            ],
        ],
        [
            'id' => 'withdrawals',
            'nav' => 'Withdrawals',
            'title' => 'Withdrawals',
            'blocks' => [
                ['type' => 'paragraph', 'content' => 'Request a withdrawal from the Wallet area. Provide valid bank details and amount within platform min/max limits. Admin review applies before payout.'],
                [
                    'type' => 'screenshot',
                    'title' => 'Withdrawal page',
                    'image' => 'assets/images/help/withdrawal.webp',
                    'caption' => 'Track your withdrawal requests and their status.',
                    'size' => 'large',
                    'alignment' => 'center',
                    'alt' => 'Withdrawal page screenshot',
                ],
                ['type' => 'warning', 'title' => 'KYC may be required', 'content' => 'Higher limits or withdrawals can require completed KYC verification.'],
            ],
        ],
        [
            'id' => 'history',
            'nav' => 'Transaction history',
            'title' => 'Transaction history',
            'blocks' => [
                ['type' => 'paragraph', 'content' => 'History lists deposits, purchases, refunds, and withdrawals with timestamps and statuses.'],
                [
                    'type' => 'screenshot',
                    'title' => 'Payment history',
                    'image' => 'assets/images/help/history.webp',
                    'caption' => 'Dashboard history of wallet movements.',
                    'size' => 'large',
                    'alignment' => 'center',
                    'alt' => 'Payment history screenshot',
                ],
                [
                    'type' => 'screenshot',
                    'title' => 'Transaction details',
                    'image' => 'assets/images/help/transaction-details.webp',
                    'caption' => 'Open a deposit to see its reference and payment timeline.',
                    'size' => 'large',
                    'alignment' => 'center',
                    'alt' => 'Transaction details screenshot',
                ],
            ],
        ],
        [
            'id' => 'statuses',
            'nav' => 'Payment statuses',
            'title' => 'Understanding payment statuses',
            'blocks' => [
                ['type' => 'bullets', 'items' => [
                    'Pending: awaiting payment confirmation or admin review',
                    'Approved / Completed: funds credited or order paid successfully',
                    'Rejected / Failed: not credited; check notes or contact support',
                ]],
            ],
        ],
        [
            'id' => 'faqs',
            'nav' => 'Common questions',
            'title' => 'Common payment questions',
            'blocks' => [
                [
                    'type' => 'faq',
                    'items' => [
                        ['q' => 'How long do bank deposits take?', 'a' => 'Usually after admin confirms your transfer. Timing depends on banking and review queue.'],
                        ['q' => 'Why was my deposit rejected?', 'a' => 'Mismatched amount, missing proof, or incorrect reference are common causes. Resubmit with correct details or contact support.'],
                        ['q' => 'Can I pay checkout with card directly?', 'a' => 'Checkout uses your platform wallet balance. Fund the wallet first, then pay.'],
                    ],
                ],
            ],
        ],
    ],
];
