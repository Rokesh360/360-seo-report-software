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

    'whatsapp' => [
        'api_url'              => env('WHATSAPP_API_URL', 'https://partnersv1.pinbot.ai/v3'),
        'api_key'              => env('WHATSAPP_API_KEY'),
        'phone_number_id'      => env('WHATSAPP_PHONE_NUMBER_ID'),
        'alert_numbers'        => env('WHATSAPP_ALERT_NUMBERS'),
        'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '91'),

        'low_budget_template'  => env(
            'WHATSAPP_LOW_BUDGET_TEMPLATE',
            'campaign_alert'
        ),

        'template_language'    => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en'),
    ],

    'meta' => [
        'graph_api_version' => env('META_GRAPH_API_VERSION', 'v21.0'),
        'daily_sync_time'   => env('META_ADS_SYNC_TIME', '14:33'),
        'business_id'       => env('META_BUSINESS_ID'),
        'api_version' => env('META_API_VERSION', 'v21.0'),
        'ad_account_id'     => env('META_AD_ACCOUNT_ID'),
        'catalog_id'        => env('META_CATALOG_ID'),
        'access_token'      => env('META_ACCESS_TOKEN'),
        'app_id'            => env('META_APP_ID'),
        'app_secret'        => env('META_APP_SECRET'),
        'redirect_uri'      => env('META_REDIRECT_URI'),
        'scopes'            => ['ads_read', 'business_management', 'catalog_management'],
    ],

    'customer_campaign' => [
        [
            'name' => '360 Lead Calls',
            'url' => env('CUSTOMER_CAMPAIGN_API_URL'),
            'api_key' => env('CUSTOMER_CAMPAIGN_API_KEY'),
        ],
        [
            'name' => '360 Leads',
            'url' => env('CRM_CAMPAIGN_API_URL'),
            'api_key' => env('CRM_CAMPAIGN_API_KEY'),
        ],
    ],
];
