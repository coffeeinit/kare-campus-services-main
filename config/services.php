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

    'payment_gateways' => [
        'billdesk' => [
            'webhook_secret' => env('KARE_BILLDESK_WEBHOOK_SECRET'),
        ],
    ],

    'university' => [
        'fees' => ['url' => env('KARE_FEES_URL'), 'api_key' => env('KARE_FEES_API_KEY'), 'checksum_key' => env('KARE_FEES_CHECKSUM_KEY')],
        'transport_fees' => ['url' => env('KARE_TRANSPORT_FEES_URL', env('KARE_FEES_URL')), 'api_key' => env('KARE_TRANSPORT_FEES_API_KEY', env('KARE_FEES_API_KEY')), 'checksum_key' => env('KARE_TRANSPORT_FEES_CHECKSUM_KEY', env('KARE_FEES_CHECKSUM_KEY'))],
        'coe' => ['url' => env('KARE_COE_URL'), 'api_key' => env('KARE_COE_API_KEY')],
        'billdesk' => ['url' => env('KARE_BILLDESK_URL'), 'api_key' => env('KARE_BILLDESK_API_KEY'), 'merchant_id' => env('KARE_BILLDESK_MERCHANT_ID'), 'request_type' => env('KARE_BILLDESK_REQUEST_TYPE', '0122'), 'checksum_key' => env('KARE_BILLDESK_CHECKSUM_KEY')],
        'mailer' => ['url' => env('KARE_MAILER_URL'), 'api_key' => env('KARE_MAILER_API_KEY')],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
