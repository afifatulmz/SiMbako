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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/auth/google/callback'),
        'guzzle' => (static function (): array {
            $caBundle = env('GOOGLE_CA_BUNDLE') ?: env('CURL_CA_BUNDLE') ?: env('SSL_CERT_FILE');

            if (! $caBundle && ! ini_get('curl.cainfo') && ! ini_get('openssl.cafile')) {
                foreach ([
                    'C:\\laragon\\etc\\ssl\\cacert.pem',
                    'C:\\php\\extras\\ssl\\cacert.pem',
                ] as $candidate) {
                    if (@is_file($candidate)) {
                        $caBundle = $candidate;
                        break;
                    }
                }
            }

            return $caBundle ? ['verify' => $caBundle] : [];
        })(),
    ],

];
