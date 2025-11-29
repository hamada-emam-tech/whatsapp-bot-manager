<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Exceptions;

/**
 * Webhook Exception
 * 
 * Thrown when webhook-related errors occur, such as:
 * - Invalid driver
 * - Invalid secret key
 * - Invalid signature
 * - Webhook processing errors
 * 
 * @package Emam\WhatsappManager\Exceptions
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class WebhookException extends WhatsappException
{
    // Inherits all functionality from WhatsappException
    // This class exists for semantic clarity and specific exception catching
}
