<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'monierate' => [
        'key' => env('MONIERATE_API_KEY'),
        'url' => env('MONIERATE_URL', 'https://api.monierate.com/core'),
        // Monierate bills per request: 300s is at most about 8,700 calls in a 30-day month.
        'cache_seconds' => env('MONIERATE_CACHE_SECONDS', 300),
    ],

    'coingecko' => [
        // Show CoinGecko (USD) prices for assets Monierate does not quote.
        'fill' => env('MARKET_COINGECKO_FILL', true),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
