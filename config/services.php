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

    'regonline' => [
        'base_url' => env('REGONLINE_BASE_URL', 'https://regonline.rs-elisabeth.com'),
        'encryption_key' => env('REGONLINE_URL_ENCRYPTION_KEY') ?: env('URL_ENCRYPTION_KEY'),
        'token_ttl' => env('REGONLINE_TOKEN_TTL', 600),
        'poli_db_connection' => env('REGONLINE_POLI_DB_CONNECTION', 'sqlsrv'),
        'poli_cache_ttl' => (int) env('REGONLINE_POLI_CACHE_TTL', 300),
        'poli_snapshot_path' => env('REGONLINE_POLI_SNAPSHOT_PATH', storage_path('app/json/regonline/poli_references.json')),
    ],

    'whatsapp' => (static function (): array {
        $raw = preg_replace('/\D+/', '', (string) env('HOSPITAL_WHATSAPP_NUMBER', '6282138907740')) ?: '6282138907740';

        $waNumber = str_starts_with($raw, '0')
            ? '62'.substr($raw, 1)
            : $raw;

        $localDigits = str_starts_with($waNumber, '62')
            ? '0'.substr($waNumber, 2)
            : $waNumber;

        $display = preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $localDigits) ?: $localDigits;

        return [
            'number' => $waNumber,
            'display' => $display,
        ];
    })(),

    'social' => (static function (): array {
        $resolveUrl = static function (string $envKey): string {
            $url = trim((string) env($envKey, ''));

            if ($url === '') {
                return '#';
            }

            if (preg_match('/^https?:\/\//i', $url) === 1) {
                return $url;
            }

            return '#';
        };

        return [
            'instagram' => $resolveUrl('HOSPITAL_SOCIAL_INSTAGRAM_URL'),
            'facebook' => $resolveUrl('HOSPITAL_SOCIAL_FACEBOOK_URL'),
            'youtube' => $resolveUrl('HOSPITAL_SOCIAL_YOUTUBE_URL'),
            'threads' => $resolveUrl('HOSPITAL_SOCIAL_THREADS_URL'),
        ];
    })(),

];
