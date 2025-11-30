<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Bot;

use Emam\WhatsappManager\Bot\Contracts\HandlerInterface;
use Emam\WhatsappManager\WhatsappManager;

class BotEngine
{
    protected array $handlers = [];

    public function __construct(
        protected WhatsappManager $manager
    ) {}

    public function register(HandlerInterface $handler): self
    {
        $this->handlers[] = $handler;
        return $this;
    }

    public function process(array $webhookPayload): void
    {
        // Extract messages from payload (simplified for Official Driver structure)
        $entry = $webhookPayload['entry'][0] ?? [];
        $changes = $entry['changes'][0] ?? [];
        $value = $changes['value'] ?? [];
        $messages = $value['messages'] ?? [];

        foreach ($messages as $message) {
            foreach ($this->handlers as $handler) {
                if ($handler->getMatcher()->matches($message)) {
                    $handler->getAction()->execute($this->manager, $message);
                    // Break after first match? Or continue? 
                    // Let's break for now to avoid multiple replies to one message
                    break;
                }
            }
        }
    }
}
