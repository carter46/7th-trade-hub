<?php

namespace App\Support;

class SocialEngagementCatalog
{
    /**
     * @return array<string, array{title: string, short_description: string, variants: list<array{name: string, sku_suffix: string, price_multiplier: float}>}>
     */
    public static function platforms(): array
    {
        return [
            'instagram-growth-pack' => [
                'title' => 'Instagram',
                'short_description' => 'Instagram likes, followers, and views.',
                'variants' => [
                    ['name' => 'Likes', 'sku_suffix' => 'likes', 'price_multiplier' => 1.0],
                    ['name' => 'Followers', 'sku_suffix' => 'followers', 'price_multiplier' => 1.5],
                    ['name' => 'Views', 'sku_suffix' => 'views', 'price_multiplier' => 1.2],
                ],
            ],
            'tiktok-engagement-boost' => [
                'title' => 'TikTok',
                'short_description' => 'TikTok likes and followers.',
                'variants' => [
                    ['name' => 'Likes', 'sku_suffix' => 'likes', 'price_multiplier' => 1.0],
                    ['name' => 'Followers', 'sku_suffix' => 'followers', 'price_multiplier' => 1.5],
                ],
            ],
            'youtube-views-lite' => [
                'title' => 'YouTube',
                'short_description' => 'YouTube views and likes.',
                'variants' => [
                    ['name' => 'Views', 'sku_suffix' => 'views', 'price_multiplier' => 1.0],
                    ['name' => 'Likes', 'sku_suffix' => 'likes', 'price_multiplier' => 1.2],
                ],
            ],
            'twitter-audience-pack' => [
                'title' => 'Twitter',
                'short_description' => 'Twitter likes and followers.',
                'variants' => [
                    ['name' => 'Likes', 'sku_suffix' => 'likes', 'price_multiplier' => 1.0],
                    ['name' => 'Followers', 'sku_suffix' => 'followers', 'price_multiplier' => 1.5],
                ],
            ],
            'facebook-growth-pack' => [
                'title' => 'Facebook',
                'short_description' => 'Facebook likes and followers.',
                'variants' => [
                    ['name' => 'Likes', 'sku_suffix' => 'likes', 'price_multiplier' => 1.0],
                    ['name' => 'Followers', 'sku_suffix' => 'followers', 'price_multiplier' => 1.5],
                ],
            ],
        ];
    }
}
