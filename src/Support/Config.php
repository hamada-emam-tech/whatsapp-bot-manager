<?php

namespace Emam\WhatsappManager\Support;

class Config
{
    protected static array $config = [];

    public static function set(array $data): void
    {
        self::$config = $data;
    }

    public static function get(string $key, $default = null)
    {
        $value = self::$config;

        foreach (explode('.', $key) as $segment) {
            if (!isset($value[$segment])) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
