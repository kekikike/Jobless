<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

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

    'firecrawl' => [
        'url' => env('FIRECRAWL_API_URL', 'https://api.firecrawl.dev/v2'),
        'key' => env('FIRECRAWL_API_KEY'),
        'timeout' => (int) env('FIRECRAWL_TIMEOUT', 30),
    ],

    'gemini' => [
        'url' => env('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 30),
    ],

    'ingesta' => [
        'max_ofertas_por_fuente' => (int) env('INGESTA_MAX_OFERTAS_POR_FUENTE', 30),
        'timeout' => (int) env('INGESTA_TIMEOUT', 25),
        'usar_ia_por_defecto' => (bool) env('INGESTA_USAR_IA', false),
        'endpoints' => [
            'remoteok' => env('INGESTA_ENDPOINT_REMOTEOK', 'https://remoteok.com/api'),
            'wwr' => env('INGESTA_ENDPOINT_WWR', 'https://weworkremotely.com/categories/remote-programming-jobs.rss'),
            'arbeitnow' => env('INGESTA_ENDPOINT_ARBEITNOW', 'https://www.arbeitnow.com/api/job-board-api'),
            'jobicy' => env('INGESTA_ENDPOINT_JOBICY', 'https://jobicy.com/api/v2/remote-jobs?count=50&industry=engineering'),
        ],
    ],

];
