<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Exceptions;

/**
 * Configuration Exception
 * 
 * Thrown when configuration-related errors occur, such as:
 * - Missing required configuration keys
 * - Invalid configuration values
 * - Configuration file errors
 * 
 * @package Emam\WhatsappManager\Exceptions
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class ConfigException extends WhatsappException
{
    // Inherits all functionality from WhatsappException
    // This class exists for semantic clarity and specific exception catching
}
