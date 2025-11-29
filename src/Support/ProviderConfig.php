<?php

namespace Emam\WhatsappManager\Support;

class ProviderConfig
{
    // Official (Meta)
    public const OFFICIAL_BASE_URL = 'https://graph.facebook.com';
    public const OFFICIAL_API_VERSION = 'v23.0';

    // Textly
    public const TEXTLY_BASE_URL = 'https://api.textly.ly/api/v1';

    // Ultramsg
    public const ULTRAMSG_BASE_URL = 'https://api.ultramsg.com';

    // WaPilot
    public const WAPILOT_BASE_URL = 'https://wapilot.net/api/v2';

    /**
     * Get the full base URL for a provider.
     */
    public static function getBaseUrl(string $provider): string
    {
        return match ($provider) {
            'official' => self::OFFICIAL_BASE_URL . '/' . self::OFFICIAL_API_VERSION,
            'textly' => self::TEXTLY_BASE_URL,
            'ultramsg' => self::ULTRAMSG_BASE_URL,
            'wapilot' => self::WAPILOT_BASE_URL,
            default => '',
        };
    }
}
