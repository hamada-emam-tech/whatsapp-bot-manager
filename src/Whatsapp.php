<?php

namespace Emam\WhatsappManager;

class Whatsapp
{
    protected static ?WhatsappManager $manager = null;

    public static function setManager(WhatsappManager $manager): void
    {
        self::$manager = $manager;
    }

    public static function __callStatic($method, $args)
    {
        if (!static::$manager) {
            throw new \RuntimeException("Whatsapp Manager is not initialized.");
        }

        return static::$manager->driver()->{$method}(...$args);
    }
}
