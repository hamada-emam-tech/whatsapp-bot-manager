<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Exceptions;

/**
 * Publish Exception
 * 
 * Thrown when file publishing operations fail, such as:
 * - Source file not found
 * - Destination already exists (without force mode)
 * - Permission errors
 * - Directory creation failures
 * 
 * @package Emam\WhatsappManager\Exceptions
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class PublishException extends WhatsappException
{
    // Inherits all functionality from WhatsappException
    // This class exists for semantic clarity and specific exception catching
}
