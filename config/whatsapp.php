<?php

/**
 * WhatsApp Manager Configuration
 * 
 * This file contains all configuration options for the WhatsApp Manager package.
 * You can customize these settings according to your needs.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Default Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default WhatsApp driver that will be used.
    | Supported: "official", "textly", "ultramsg", "wapilot"
    |
    */
    'default' => env('WHATSAPP_DRIVER', 'official'),

    /*
    |--------------------------------------------------------------------------
    | Driver Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure the driver settings for each WhatsApp provider.
    | Each driver has its own required configuration fields.
    |
    */
    'drivers' => [
        
        'official' => [
            'token' => env('WHATSAPP_OFFICIAL_TOKEN'),
            'phone_number_id' => env('WHATSAPP_OFFICIAL_PHONE_ID'),
            'business_account_id' => env('WHATSAPP_OFFICIAL_BUSINESS_ID'),
            'verify_token' => env('WHATSAPP_OFFICIAL_VERIFY_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],

        'textly' => [
            'token' => env('WHATSAPP_TEXTLY_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],

        'ultramsg' => [
            'id' => env('WHATSAPP_ULTRAMSG_ID'),
            'token' => env('WHATSAPP_ULTRAMSG_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],

        'wapilot' => [
            'id' => env('WHATSAPP_WAPILOT_ID'),
            'token' => env('WHATSAPP_WAPILOT_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Configure webhook handling for incoming messages and status updates.
    |
    */
    'webhook' => [
        'enabled' => env('WHATSAPP_WEBHOOK_ENABLED', true),
        'verify_signature' => env('WHATSAPP_WEBHOOK_VERIFY', true),
        'secret' => env('WHATSAPP_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Enable logging of WhatsApp API requests and responses.
    |
    */
    'logging' => [
        'enabled' => env('WHATSAPP_LOGGING_ENABLED', false),
        'channel' => env('WHATSAPP_LOG_CHANNEL', 'default'),
    ],
];
